<?php

namespace App\Services\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\Position;
use DomainException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PlanningWorkbook
{
    public const FIELDS = [
        'HO' => ['hod_name','job_code','employment_type','cost_center','pnl_mapping','employee_name','employee_id',
            'join_date','division','department','brand','job_grade','reporting_manager','remarks'],
        'STORE' => ['division','brand','store_code','store_status','mall','employee_name','employee_id','join_date','employee_status','job_title'],
    ];
    private const SHEETS = ['HO' => ['HO-MPP', 4, WorkbookParser::HO], 'STORE' => ['STORE DETAILS-MPP', 7, WorkbookParser::STORE]];

    public function __construct(private HodPositionService $positions, private WorkbookParser $parser) {}

    private function values(Position $position): array
    {
        $values = [];
        foreach (self::FIELDS[$position->position_type] as $field) {
            $values[$field] = $field === 'join_date' ? $position->join_date?->format('Y-m-d') : $position->$field;
        }
        foreach (Position::MONTHS as $month) {
            $values[$month] = is_null($position->$month) ? null : ($position->$month ? 'Y' : 'N');
        }
        return $values;
    }

    private function digest(array $values): string
    {
        return hash('sha256', json_encode(array_values($values), JSON_THROW_ON_ERROR));
    }

    public function export(Batch $batch, int $user): Spreadsheet
    {
        $this->positions->assertVisible($batch, $user);
        $book = new Spreadsheet();
        foreach (self::SHEETS as $type => [$title]) {
            $sheet = ($type === 'HO' ? $book->getActiveSheet() : $book->createSheet())->setTitle($title);
            $rows = Position::query()->forHod($user, $batch->id)->where('position_type', $type)->lazyById();
            $this->writeSheet($sheet, $type, $batch->id, $batch->year, $user, $rows);
        }
        $book->setActiveSheetIndex(0);
        return $book;
    }

    private function writeSheet(Worksheet $sheet, string $type, int $batchId, int $year, int $user, iterable $rows): void
    {
        [, $header, $labels] = self::SHEETS[$type];
        $sheet->fromArray($labels, null, 'A'.$header);
        foreach (Position::MONTHS as $index => $month) {
            $cell = $sheet->getCell([count($labels) + $index + 1, $header]);
            $cell->setValue(Date::formattedPHPToExcel($year, $index + 1, 1));
            $cell->getStyle()->getNumberFormat()->setFormatCode('mmm-yy');
        }
        $lastColumn = Coordinate::stringFromColumnIndex(count($labels) + 12);
        $snapshot = [];
        $row = $header;
        foreach ($rows as $position) {
            ++$row;
            $values = $this->values($position);
            $column = 0;
            foreach ($values as $field => $value) {
                ++$column;
                if ($value === null) continue;
                $cell = $sheet->getCell([$column, $row]);
                if ($field === 'join_date') {
                    $cell->setValue(Date::PHPToExcel(new \DateTimeImmutable($value)));
                    $cell->getStyle()->getNumberFormat()->setFormatCode('yyyy-mm-dd');
                } else {
                    $cell->setValueExplicit($value, DataType::TYPE_STRING);
                }
            }
            $snapshot[$this->identityKey($type, $values)][] = [
                $position->id, $this->positions->revision($position), $this->digest($values),
                $type === 'STORE' ? $this->storeRoleKey($values) : null,
            ];
        }
        // Workbook properties travel with the file when the user sorts, inserts or moves rows.
        $payload = Crypt::encryptString(json_encode([$batchId, $user, $type, $snapshot], JSON_THROW_ON_ERROR));
        $properties = $sheet->getParent()->getProperties();
        $chunks = str_split($payload, 240);
        $properties->setCustomProperty("MPP-$type-count", count($chunks));
        foreach ($chunks as $i => $chunk) {
            $properties->setCustomProperty("MPP-$type-$i", $chunk);
        }
        $sheet->setAutoFilter("A$header:$lastColumn$row");
        $sheet->freezePane('A'.($header + 1));
        $sheet->getStyle("A$header:$lastColumn$header")->getFont()->setBold(true);
        foreach ($labels as $i => $label) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth(max(18, strlen($label) + 3));
        }
    }

    private function identityKey(string $type, array $values): string
    {
        $parts = $type === 'HO' ? [$values['job_code']] : [
            $values['brand'], $values['store_code'], $values['job_title'],
            $values['employee_id'] ?? $values['employee_name'],
        ];
        return $this->digest(array_map(fn ($v) => mb_strtoupper(trim((string) $v)), $parts));
    }

    private function storeRoleKey(array $values): string
    {
        return $this->digest(array_map(fn ($field) => mb_strtoupper(trim((string) $values[$field])),
            ['brand', 'store_code', 'job_title']));
    }

    // Resolve holder replacements after exact matches so a new hire in an occupied role
    // never replaces an existing row that is still present elsewhere in the worksheet.
    private function resolveStoreHolders(array &$edits, array $snapshot, array $seen): void
    {
        $remaining = [];
        foreach ($snapshot as $matches) {
            foreach ($matches as $entry) {
                if (!isset($seen[$entry[0]]) && isset($entry[3])) {
                    $remaining[$entry[3]][] = $entry;
                }
            }
        }
        $incoming = [];
        foreach ($edits as $index => [$id, , $values, , $type]) {
            if ($id === null && $type === 'STORE') $incoming[$this->storeRoleKey($values)][] = $index;
        }
        foreach ($incoming as $role => $indices) {
            $candidates = $remaining[$role] ?? [];
            if (!$candidates) continue;
            if (count($candidates) !== 1 || count($indices) !== 1) {
                $label = $edits[$indices[0]][3];
                throw new DomainException("$label: several Store rows could match this change. Keep existing rows when adding staff, or replace the holder in MPP.");
            }
            [$edits[$indices[0]][0], $edits[$indices[0]][1]] = $candidates[0];
        }
    }

    private function snapshot(Spreadsheet $book, string $type, Batch $batch, int $user): array
    {
        $properties = $book->getProperties();
        $count = (int) $properties->getCustomPropertyValue("MPP-$type-count");
        if (!$count) return [];
        if ($count < 1 || $count > 50000) throw new DomainException('Invalid workbook. Download a fresh copy.');
        $payload = '';
        for ($i = 0; $i < $count; $i++) {
            $payload .= $properties->getCustomPropertyValue("MPP-$type-$i");
        }
        try {
            $data = json_decode(Crypt::decryptString($payload), true);
        } catch (DecryptException) {
            throw new DomainException('Workbook information could not be verified. Download a fresh copy.');
        }
        if (!is_array($data) || array_slice($data, 0, 3) !== [$batch->id, $user, $type]) {
            throw new DomainException('Use the workbook downloaded for this batch and account.');
        }
        return $data[3];
    }

    public function import(string $path, Batch $batch, int $user): array
    {
        $this->positions->assertVisible($batch, $user);
        abort_unless($this->positions->canEdit($batch, $user), 409, 'Planning is locked.');
        $edits = $this->readEdits($path, $batch, $user);
        usort($edits, fn ($a, $b) => ($a[0] === null) <=> ($b[0] === null));
        return DB::transaction(function () use ($edits, $batch, $user) {
            Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $added = $updated = 0;
            $known = null;
            foreach ($edits as [$id, $revision, $values, $label, $type]) {
                try {
                    if ($id === null) {
                        if ($known === null) {
                            $known = [];
                            foreach (Position::query()->forHod($user, $batch->id)->lazyById() as $existing) {
                                $existingValues = $this->values($existing);
                                $known[$existing->position_type][$this->identityKey($existing->position_type, $existingValues)][] = $this->digest($existingValues);
                            }
                        }
                        $key = $this->identityKey($type, $values);
                        $digest = $this->digest($values);
                        $matches = $known[$type][$key] ?? [];
                        if (in_array($digest, $matches, true)) continue;
                        if ($matches) {
                            throw new DomainException("$label: this position already exists. Download the latest workbook and edit its existing row.");
                        }
                        $this->positions->addFromWorkbook($batch, $user, $type, $values);
                        $known[$type][$key][] = $digest;
                        $added++;
                        continue;
                    }
                    $current = $this->values($this->positions->position($batch, $user, $id));
                    $cells = array_filter($values, fn ($v, $k) => $current[$k] !== $v, ARRAY_FILTER_USE_BOTH);
                    if (!$cells) continue;
                    $updated += (int) $this->positions->change($batch, $user, $id, compact('revision', 'cells'), 'UPDATE_POSITION');
                } catch (ValidationException $e) {
                    throw new DomainException("$label: ".collect($e->errors())->flatten()->first());
                } catch (HttpExceptionInterface $e) {
                    throw new DomainException("$label: ".($e->getMessage() ?: 'Position unavailable. Download again.'));
                }
            }
            return compact('added', 'updated');
        }, 3);
    }

    private function readEdits(string $path, Batch $batch, int $user): array
    {
        $archive = new \ZipArchive();
        if ($archive->open($path) !== true) {
            throw new DomainException('Choose a valid .xlsx workbook.');
        }
        try {
            $bytes = 0;
            for ($i = 0; $i < $archive->numFiles; $i++) {
                $bytes += $archive->statIndex($i)['size'];
                if ($bytes > 128 * 1024 * 1024) {
                    throw new DomainException('Workbook exceeds the supported uncompressed size.');
                }
            }
        } finally {
            $archive->close();
        }
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(array_column(self::SHEETS, 0));
        $info = $reader->listWorksheetInfo($path);
        foreach ($info as $sheet) {
            if ($sheet['totalRows'] > WorkbookReadFilter::MAX_ROW || $sheet['totalColumns'] > 27) {
                throw new DomainException('Upload the two-sheet planning download with its original columns.');
            }
        }
        if (count($info) !== 2) {
            throw new DomainException('Upload the two-sheet planning download.');
        }
        $book = $reader->load($path);
        try {
            $edits = [];
            $seen = [];
            $legacyRows = [];
            foreach (self::SHEETS as $type => [$title, $header, $labels]) {
                $sheet = $book->getSheetByName($title);
                if (!$sheet) {
                    throw new DomainException("Missing sheet: $title.");
                }
                $this->parser->validateHeaders($sheet, $header, $labels, $batch->year);
                $fields = array_merge(self::FIELDS[$type], Position::MONTHS);
                $meta = count($fields) + 1;
                $legacy = $sheet->getCell([$meta, $header])->getValue() === 'MPP row reference';
                $snapshot = $this->snapshot($book, $type, $batch, $user);
                $last = $sheet->getHighestDataRow();
                for ($row = $header + 1; $row <= $last; $row++) {
                    $values = $this->readRow($sheet, $fields, $row);
                    if (!array_filter($values, fn ($v) => $v !== null)) continue;
                    $label = "$title row $row";
                    $token = $legacy ? $sheet->getCell([$meta, $row])->getValue() : null;
                    if (!$token) {
                        $matches = $snapshot[$this->identityKey($type, $values)] ?? [];
                        $digest = $this->digest($values);
                        if (count($matches) > 1) {
                            foreach ($matches as [$candidate, , $hash]) {
                                if (!isset($seen[$candidate]) && $digest === $hash) {
                                    $seen[$candidate] = true;
                                    continue 2;
                                }
                            }
                            throw new DomainException("$label: multiple positions match this row. Edit this position in MPP.");
                        }
                        [$id, $revision, $original] = $matches[0] ?? [null, null, null];
                        if ($id !== null && isset($seen[$id])) {
                            throw new DomainException("$label: duplicate position. Check the job code or Store position details.");
                        }
                        if ($id !== null) $seen[$id] = true;
                        if ($original !== $digest) $edits[] = [$id, $revision, $values, $label, $type];
                        continue;
                    }
                    try {
                        $ref = json_decode(Crypt::decryptString((string) $token), true);
                    } catch (DecryptException) {
                        throw new DomainException("$title row $row: unable to verify this row. Download a fresh workbook.");
                    }
                    if (!is_array($ref) || count($ref) !== 6 || [$batch->id, $user, $type] !== array_slice($ref, 0, 3)) {
                        throw new DomainException("$label: use a workbook from this batch and account.");
                    }
                    $legacyRows[$ref[3]][] = [$ref, $values, $label, $type];
                }
                if ($type === 'STORE') $this->resolveStoreHolders($edits, $snapshot, $seen);
            }
        } finally {
            $book->disconnectWorksheets();
        }
        foreach ($legacyRows as $rows) {
            $originalKey = null;
            if (count($rows) > 1) {
                foreach ($rows as [$ref, $values, , $type]) {
                    if ($this->digest($values) === $ref[5]) $originalKey = $this->identityKey($type, $values);
                }
                if ($originalKey === null) {
                    throw new DomainException($rows[0][2].': copied rows cannot be distinguished. Download the current workbook and paste the planning cells again.');
                }
            }
            foreach ($rows as [$ref, $values, $label, $type]) {
                if ($this->digest($values) === $ref[5]) continue;
                if ($originalKey !== null) {
                    if ($this->identityKey($type, $values) === $originalKey) {
                        throw new DomainException("$label: the same position appears twice with different values.");
                    }
                    $edits[] = [null, null, $values, $label, $type];
                } else {
                    $edits[] = [$ref[3], $ref[4], $values, $label, $type];
                }
            }
        }
        return $edits;
    }

    private function readRow(Worksheet $sheet, array $fields, int $row): array
    {
        $values = [];
        foreach ($fields as $index => $field) {
            $cell = $sheet->getCell([$index + 1, $row]);
            if (in_array($cell->getDataType(), [DataType::TYPE_FORMULA, DataType::TYPE_ERROR], true)) {
                throw new DomainException($sheet->getTitle()." row $row: enter a value in $field.");
            }
            $value = $cell->getValue();
            if ($field === 'join_date' && is_numeric($value) && $value > 0 && $value < 2958466) {
                $value = Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }
            $values[$field] = $value === null || $value === '' ? null : (string) $value;
        }
        return $values;
    }
}
