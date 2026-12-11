<?php

namespace App\Services\Mpp;

use App\Models\Mpp\Position;
use DateTimeImmutable;
use DomainException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WorkbookParser
{
    private const HO = ['HOD', 'Unique JOB CODE', 'Type', 'Cost Center', 'PnL Mapping', 'Name', 'NIP', 'Join Date', 'Division', 'Department', 'Brand', 'Job Grade', 'Reporting Manager', 'Remarks for New Position (if any)'];
    private const STORE = ['Division', 'Brand', 'Store Code', 'Status', 'Mall', 'Current Job Holder', 'NIP', 'Join Date', 'Emp Status', 'Budgeted (title)'];

    public function parse(string $path, int $year): array
    {
        $filter = new WorkbookReadFilter();
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['HO-MPP', 'STORE DETAILS-MPP']);
        $reader->setReadFilter($filter);
        $book = $reader->load($path);

        $positions = [];
        $errors = [];
        $warnings = [];
        $failed = 0;
        $total = 0;
        $warningCount = 0;
        $codes = [];
        $stats = ['HO' => ['positions' => 0, 'vacant' => 0, 'december' => 0], 'STORE' => ['positions' => 0, 'vacant' => 0, 'december' => 0]];

        try {
            if ($filter->overflow) {
                throw new DomainException('Template exceeds the supported row limit (10,007 sheet rows).');
            }

            foreach (['HO' => ['HO-MPP', 4, self::HO], 'STORE' => ['STORE DETAILS-MPP', 7, self::STORE]] as $type => [$name, $header, $columns]) {
                $sheet = $book->getSheetByName($name);
                if (!$sheet) {
                    throw new DomainException("Required sheet missing: {$name}.");
                }
                $this->validateHeaders($sheet, $header, $columns, $year);
                for ($row = $header + 1; $row <= $sheet->getHighestDataRow(); $row++) {
                    try {
                        $values = [];
                        for ($col = 1; $col <= count($columns) + 12; $col++) {
                            $values[] = $this->value($sheet, $col, $row);
                        }
                        if (!array_filter(array_slice($values, 0, count($columns)), fn ($v) => $v !== null && $v !== '')) {
                            continue;
                        }
                        $total++;
                        $warn = [];
                        $position = $this->position($values, $type, $row, $warn);
                        if ($type === 'HO') {
                            $code = mb_strtoupper($position['job_code']);
                            if (isset($codes[$code])) {
                                $warn[] = 'Repeated HO job code; a separate position will be retained.';
                            }
                            $codes[$code] = true;
                        }

                        foreach ($warn as $message) {
                            $warningCount++;
                            if (count($warnings) < 200) {
                                $warnings[] = "{$name} row {$row}: {$message}";
                            }
                        }
                        $positions[] = $position;
                        $stats[$type]['positions']++;
                        $stats[$type]['vacant'] += (int) $position['is_vacant'];
                        $stats[$type]['december'] += (int) ($position['december'] === true);
                    } catch (DomainException $e) {
                        $failed++;
                        if (count($errors) < 200) {
                            $errors[] = "{$name} row {$row}: ".$e->getMessage();
                        }
                    }
                }
            }
            if (!$positions && !$failed) {
                throw new DomainException('No valid position rows found.');
            }

            return [
                'positions' => $positions,
                'total' => count($positions) + $failed,
                'failed' => $failed,
                'stats' => $stats,
                'errors' => $errors,
                'warnings' => $warnings,
                'warning_count' => $warningCount,
            ];
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function validateHeaders(Worksheet $sheet, int $row, array $headers, int $year): void
    {
        foreach ($headers as $i => $expected) {
            $actual = $this->value($sheet, $i + 1, $row);
            if (mb_strtolower(trim((string) $actual)) !== mb_strtolower($expected)) {
                throw new DomainException("Invalid header in {$sheet->getTitle()} at column ".($i + 1).". Expected {$expected}.");
            }
        }
        for ($m = 1; $m <= 12; $m++) {
            $value = $this->value($sheet, count($headers) + $m, $row);
            if (!is_numeric($value) || Date::excelToDateTimeObject((float) $value)->format('Y-m') !== sprintf('%04d-%02d', $year, $m)) {
                throw new DomainException("Invalid monthly header in {$sheet->getTitle()}; expected planning year {$year}, month {$m}.");
            }
        }
    }

    private function value(Worksheet $sheet, int $col, int $row): mixed
    {
        $cell = $sheet->getCell([$col, $row]);
        if ($cell->getDataType() === DataType::TYPE_FORMULA || $cell->getDataType() === DataType::TYPE_ERROR) {
            throw new DomainException('Formula or error cell found in an imported column; use values only.');
        }
        $value = $cell->getValue();
        return is_string($value) ? trim($value) : $value;
    }

    private function text(mixed $value, int $length, string $field, bool $required = false): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            if ($required) {
                throw new DomainException("Missing {$field}.");
            }
            return null;
        }
        if (mb_strlen($value) > $length) {
            throw new DomainException("{$field} exceeds {$length} characters.");
        }
        return $value;
    }

    private function position(array $v, string $type, int $row, array &$warnings): array
    {
        $ho = $type === 'HO';
        $name = $this->text($v[5], 200, 'employee name');
        $remarks = $ho ? $this->text($v[13], 12000, 'remarks') : null;
        $rawNip = trim((string) ($v[6] ?? ''));
        $nipIsNote = !$ho && mb_strlen($rawNip) > 20
            && preg_match('/\\p{L}/u', $rawNip) === 1;

        if ($nipIsNote) {
            // Keep planning notes from the Store NIP column without inventing an employee ID.
            $remarks = trim(($remarks ? $remarks."\n" : '').'Original NIP cell: '.$this->text($rawNip, 12000, 'NIP note'));
            $nip = null;
            $warnings[] = 'NIP contains a long text value; original value preserved in remarks, NIP left empty for review.';
        } else {
            $nip = $this->text($v[6], 20, 'NIP');
        }
        $jobTitle = $ho ? null : $this->text($v[9], 150, 'budgeted title');

        if (!$ho && $jobTitle === null) {
            $warnings[] = 'Budgeted title is missing; position retained with an empty title for review.';
        }
        $vacant = ($ho && mb_strtoupper((string) $v[2]) === 'VACANT')
            || preg_match('/^VACANT\\b/i', (string) $name) === 1;

        if (!$name && !$nip && !$ho && $v[2] && $v[9]) {
            $vacant = true;
            $warnings[] = 'Blank job holder with store code and budgeted title treated as VACANT; review before confirming.';
        }
        if ($vacant && $nip !== null) {
            throw new DomainException('VACANT position has a NIP; review the source.');
        }
        if (!$vacant && !$name) {
            throw new DomainException('Missing employee name.');
        }
        if (!$vacant && !$nip && !$nipIsNote) {
            $warnings[] = 'Non-vacant position has no NIP; retained for review.';
        }

        if ($vacant && $name && mb_strtoupper($name) !== 'VACANT') {
            $remarks = trim(($remarks ? $remarks."\n" : '').'Original job holder: '.$name);
        }
        $date = null;
        if ($v[7] !== null && $v[7] !== '') {
            if (is_numeric($v[7]) && (float) $v[7] > 0 && (float) $v[7] < 2958466) {
                $date = Date::excelToDateTimeObject((float) $v[7])->format('Y-m-d');
            } else {
                $str = (string) $v[7];
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $str);
                if ($parsed && $parsed->format('Y-m-d') === $str) {
                    $date = $str;
                } else {
                    $remarks = trim(($remarks ? $remarks."\n" : '').'Original join date: '.$this->text($str, 255, 'join date note'));
                    $warnings[] = 'Non-date join value preserved in remarks; join date left empty.';
                }
            }
        }
        $p = [
            'position_type' => $type, 'source_row' => $row,
            'employee_name' => $vacant ? 'VACANT' : $name,
            'employee_id' => $nip, 'join_date' => $date, 'is_vacant' => $vacant,
            'division' => mb_strtoupper($this->text($v[$ho ? 8 : 0], 150, 'division', true)),
            'hod_name' => $ho ? $this->text($v[0], 150, 'HOD') : null,
            'job_code' => $ho ? $this->text($v[1], 100, 'job code', true) : null,
            'employment_type' => $ho ? $this->text($v[2], 50, 'type') : null,
            'cost_center' => $ho ? $this->text($v[3], 150, 'cost center') : null,
            'pnl_mapping' => $ho ? $this->text($v[4], 100, 'PnL mapping') : null,
            'department' => $ho ? $this->text($v[9], 150, 'department') : null,
            // HO-MPP K is descriptive only; Store assignment uses STORE DETAILS-MPP B.
            'brand' => $ho
                ? $this->text($v[10], 150, 'HO brand')
                : $this->text($v[1], 150, 'Store brand'),
            'job_grade' => $ho ? $this->text($v[11], 100, 'job grade') : null,
            'reporting_manager' => $ho ? $this->text($v[12], 200, 'reporting manager') : null,
            'remarks' => $remarks,
            'store_code' => !$ho ? $this->text($v[2], 100, 'store code', true) : null,
            'store_status' => !$ho ? $this->text($v[3], 50, 'store status') : null,
            'mall' => !$ho ? $this->text($v[4], 200, 'mall') : null,
            'employee_status' => !$ho ? $this->text($v[8], 50, 'employee status') : null,
            'job_title' => $jobTitle,
        ];
        foreach (Position::MONTHS as $i => $month) {
            $cell = mb_strtoupper(trim((string) ($v[($ho ? 14 : 10) + $i] ?? '')));
            $p[$month] = match ($cell) {
                'Y' => true, 'N' => false, '' => null,
                default => throw new DomainException("Invalid {$month} value; expected Y, N or blank."),
            };
        }
        return $p;
    }
}
