<?php

namespace Tests\Unit;

use App\Imports\EmployeeDetailsSheetImport;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class EmployeeDetailsSheetImportTest extends TestCase
{
    #[DataProvider('jobLevelCodes')]
    public function test_import_maps_and_normalizes_job_level_code(
        mixed $input,
        ?string $expected
    ): void {
        $import = new EmployeeDetailsSheetImport('test-batch');
        $method = new ReflectionMethod($import, 'buildImportData');

        $data = $method->invoke($import, new Collection([
            'job_level_code' => $input,
            'store_code' => 'STORE_KG',
        ]));

        $this->assertSame($expected, $data['job_level_code']);
        $this->assertArrayNotHasKey('employee_level_code', $data);
        $this->assertSame('STORE_KG', $data['store_code']);
    }

    public static function jobLevelCodes(): array
    {
        return [
            'Excel code' => ['GRD00032_KG', 'GRD00032'],
            'leading zeros' => ['GRD00000_KG', 'GRD00000'],
            'already normalized' => ['GRD00032', 'GRD00032'],
            'surrounding whitespace' => ['  GRD00032_KG  ', 'GRD00032'],
            'lowercase suffix' => ['GRD00032_kg', 'GRD00032'],
            'other suffix preserved' => ['GRD00032_OTHER', 'GRD00032_OTHER'],
            'only trailing suffix removed' => ['GRD_KG00032', 'GRD_KG00032'],
            'null' => [null, null],
            'empty' => ['', null],
            'whitespace' => ['  ', null],
            'placeholder' => ['N/A', null],
            'dash placeholder' => ['-', null],
        ];
    }

    public function test_legacy_header_is_saved_as_normalized_job_level_code(): void
    {
        $import = new EmployeeDetailsSheetImport('test-batch');
        $build = new ReflectionMethod($import, 'buildImportData');
        $prepare = new ReflectionMethod($import, 'prepareUpdateData');

        $data = $build->invoke($import, new Collection([
            'employee_level_code' => 'GRD00032_KG',
        ]));
        $update = $prepare->invoke($import, $data);

        $this->assertSame('GRD00032', $data['job_level_code']);
        $this->assertSame('GRD00032', $update['job_level_code']);
        $this->assertArrayNotHasKey('employee_level_code', $data);
    }

    public function test_new_header_takes_priority_when_both_headers_exist(): void
    {
        $import = new EmployeeDetailsSheetImport('test-batch');
        $build = new ReflectionMethod($import, 'buildImportData');

        $data = $build->invoke($import, new Collection([
            'employee_level_code' => 'GRD00001_KG',
            'job_level_code' => 'GRD00032_KG',
        ]));

        $this->assertSame('GRD00032', $data['job_level_code']);
    }

    public function test_missing_job_level_header_rejects_import(): void
    {
        $import = new EmployeeDetailsSheetImport('test-batch');
        $build = new ReflectionMethod($import, 'buildImportData');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Header Job Level Code atau Employee Level Code tidak ditemukan');

        $build->invoke($import, new Collection(['employee_id' => '12345']));
    }

    public function test_empty_job_level_does_not_overwrite_existing_value(): void
    {
        $import = new EmployeeDetailsSheetImport('test-batch');
        $build = new ReflectionMethod($import, 'buildImportData');
        $prepare = new ReflectionMethod($import, 'prepareUpdateData');

        $data = $build->invoke($import, new Collection(['job_level_code' => null]));

        $this->assertArrayNotHasKey('job_level_code', $prepare->invoke($import, $data));
    }
}
