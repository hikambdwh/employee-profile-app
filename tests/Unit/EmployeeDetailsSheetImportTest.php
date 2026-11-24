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
}
