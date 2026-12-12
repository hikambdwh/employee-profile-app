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
        $meta = count($labels) + 13;
        $metaColumn = Coordinate::stringFromColumnIndex($meta);
        $sheet->setCellValue($metaColumn.$header, 'MPP row reference');
        $sheet->getColumnDimension($metaColumn)->setVisible(false);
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
            $reference = [$batchId, $user, $type, $position->id, $this->positions->revision($position), $this->digest($values)];
            $sheet->setCellValueExplicit($metaColumn.$row, Crypt::encryptString(json_encode($reference)), DataType::TYPE_STRING);
        }
        $sheet->setAutoFilter("A$header:$metaColumn$row");
        $sheet->freezePane('A'.($header + 1));
        $sheet->getStyle("A$header:$metaColumn$header")->getFont()->setBold(true);
        foreach ($labels as $i => $label) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth(max(18, strlen($label) + 3));
        }
    }

    public function import(string $path, Batch $batch, int $user): int
    {
        $this->positions->assertVisible($batch, $user);
        abort_unless($this->positions->canEdit($batch, $user), 409, 'Planning is locked.');
        $edits = $this->readEdits($path, $batch, $user);
        return DB::transaction(function () use ($edits, $batch, $user) {
            $count = 0;
            foreach ($edits as [$id, $revision, $values, $label]) {
                try {
                    $current = $this->values($this->positions->position($batch, $user, $id));
                    $cells = array_filter($values, fn ($v, $k) => $current[$k] !== $v, ARRAY_FILTER_USE_BOTH);
                    $count += (int) $this->positions->change($batch, $user, $id, compact('revision', 'cells'), 'UPDATE_POSITION');
                } catch (ValidationException $e) {
                    throw new DomainException("$label: ".collect($e->errors())->flatten()->first());
                } catch (HttpExceptionInterface $e) {
                    throw new DomainException("$label: ".($e->getMessage() ?: 'Position unavailable. Download again.'));
                }
            }
            return $count;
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
            foreach (self::SHEETS as $type => [$title, $header, $labels]) {
                $sheet = $book->getSheetByName($title);
                if (!$sheet) {
                    throw new DomainException("Missing sheet: $title.");
                }
                $this->parser->validateHeaders($sheet, $header, $labels, $batch->year);
                $fields = array_merge(self::FIELDS[$type], Position::MONTHS);
                $meta = count($fields) + 1;
                if ($sheet->getCell([$meta, $header])->getValue() !== 'MPP row reference') {
                    throw new DomainException("Missing row references in $title. Use a fresh MPP download.");
                }
                $last = $sheet->getHighestDataRow();
                for ($row = $header + 1; $row <= $last; $row++) {
                    $values = $this->readRow($sheet, $fields, $row);
                    $token = $sheet->getCell([$meta, $row])->getValue();
                    if (!$token && !array_filter($values, fn ($v) => $v !== null)) {
                        continue;
                    }
                    try {
                        $ref = json_decode(Crypt::decryptString((string) $token), true);
                    } catch (DecryptException) {
                        throw new DomainException("$title row $row: missing or invalid row reference. Add new positions in MPP.");
                    }
                    if (!is_array($ref) || count($ref) !== 6 || [$batch->id, $user, $type] !== array_slice($ref, 0, 3) || isset($seen[$ref[3]])) {
                        throw new DomainException("$title row $row: duplicate or incompatible row reference.");
                    }
                    $seen[$ref[3]] = true;
                    if ($this->digest($values) !== $ref[5]) {
                        $edits[] = [$ref[3], $ref[4], $values, "$title row $row"];
                    }
                }
            }
        } finally {
            $book->disconnectWorksheets();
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
