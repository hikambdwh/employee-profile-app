<?php

namespace Tests\Unit\Mpp;

use App\Services\Mpp\WorkbookParser;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

class WorkbookParserTest extends TestCase
{
    public function test_store_notes_and_missing_title_preserve_positions(): void
    {
        $workbook = new Spreadsheet();
        $ho = $workbook->getActiveSheet();
        $ho->setTitle('HO-MPP');
        $store = $workbook->createSheet();
        $store->setTitle('STORE DETAILS-MPP');
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[] = Date::PHPToExcel(new \DateTimeImmutable(sprintf('2027-%02d-01', $m)));
        }
        $ho->fromArray(array_merge(['HOD', 'Unique JOB CODE', 'Type', 'Cost Center', 'PnL Mapping', 'Name', 'NIP', 'Join Date', 'Division', 'Department', 'Brand', 'Job Grade', 'Reporting Manager', 'Remarks for New Position (if any)'], $months), null, 'A4');
        $store->fromArray(array_merge(['Division', 'Brand', 'Store Code', 'Status', 'Mall', 'Current Job Holder', 'NIP', 'Join Date', 'Emp Status', 'Budgeted (title)'], $months), null, 'A7');
        $plan = array_fill(0, 12, 'Y');
        $ho->fromArray(array_merge(['HOD A', 'HO-001', 'Existing', null, null, 'HO Employee', '11111', null, 'DIVISION A', null, 'SHARED SERVICES', null, null, null], $plan), null, 'A5');
        $store->fromArray(array_merge(['DIVISION A', 'Brand A', 'S01', 'Existing', 'Mall', 'Employee A', 'Will Replace from Ciputra World', null, 'Full Time', 'SA'], $plan), null, 'A8');
        $store->fromArray(array_merge(['DIVISION A', 'Brand A', 'S01', 'Existing', 'Mall', 'Employee B', '12345', null, 'Full Time', null], $plan), null, 'A9');
        $store->fromArray(array_merge(['DIVISION A', 'Brand A', 'S01', 'Existing', 'Mall', 'VACANT', null, null, 'Full Time', null], $plan), null, 'A10');

        $path = tempnam(sys_get_temp_dir(), 'mpp-test-');
        try {
            (new Xlsx($workbook))->save($path);
            $result = (new WorkbookParser())->parse($path, 2027);
            self::assertSame(0, $result['failed']);
            self::assertSame(3, $result['stats']['STORE']['positions']);
            self::assertSame(3, $result['stats']['STORE']['december']);
            self::assertSame(1, $result['stats']['STORE']['vacant']);
            self::assertSame('HO', $result['positions'][0]['position_type']);
            self::assertSame('SHARED SERVICES', $result['positions'][0]['brand']);
            self::assertSame('STORE', $result['positions'][1]['position_type']);
            self::assertSame('Brand A', $result['positions'][1]['brand']);
            self::assertNull($result['positions'][1]['employee_id']);
            self::assertStringContainsString('Will Replace from Ciputra World', $result['positions'][1]['remarks']);
            self::assertFalse($result['positions'][1]['is_vacant']);
            self::assertNull($result['positions'][2]['job_title']);
            self::assertTrue($result['positions'][3]['is_vacant']);
            self::assertSame(3, $result['warning_count']);
        } finally {
            $workbook->disconnectWorksheets();
            unlink($path);
        }
    }
}
