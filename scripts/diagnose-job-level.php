<?php

// Run from the deployed application: php scripts/diagnose-job-level.php
// This script only reads metadata/data and fills an unsaved model in memory.

use App\Imports\EmployeeDetailsSheetImport;
use App\Models\employee_details;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$runtime = [
    'php_version' => PHP_VERSION,
    'php_sapi' => PHP_SAPI,
    'memory_limit' => ini_get('memory_limit'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time'),
    'default_filesystem_disk' => config('filesystems.default'),
];
foreach ([
    'zip', 'xml', 'xmlreader', 'xmlwriter', 'mbstring', 'fileinfo',
] as $extension) {
    $runtime['extensions'][$extension] = extension_loaded($extension);
}
foreach ([
    App\Services\EmployeeExcelChunkService::class => 'app/Services/EmployeeExcelChunkService.php',
    EmployeeDetailsSheetImport::class => 'app/Imports/EmployeeDetailsSheetImport.php',
    App\Models\Source::class => 'app/Models/Source.php',
    employee_details::class => 'app/Models/employee_details.php',
    App\Models\EmployeeImportBatch::class => 'app/Models/EmployeeImportBatch.php',
] as $class => $expectedPath) {
    try {
        $loadable = class_exists($class);
        $runtime['classes'][$class] = [
            'loadable' => $loadable,
            'expected_path_exists' => is_file(base_path($expectedPath)),
            'loaded_file' => $loadable ? (new ReflectionClass($class))->getFileName() : null,
        ];
    } catch (Throwable $exception) {
        $runtime['classes'][$class] = ['loadable' => false, 'error' => $exception->getMessage()];
    }
}
echo json_encode(['runtime' => $runtime], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;

try {
    $model = new employee_details();
    $db = $model->getConnection();
    $report = [
        'database_host' => $db->getConfig('host'),
        'database_name' => $db->getDatabaseName(),
        'model_file' => (new ReflectionClass($model))->getFileName(),
        'importer_file' => (new ReflectionClass(EmployeeDetailsSheetImport::class))->getFileName(),
        'fillable' => $model->getFillable(),
        'guarded' => $model->getGuarded(),
        'job_level_code_is_fillable' => $model->isFillable('job_level_code'),
    ];

    $import = new EmployeeDetailsSheetImport('diagnostic-only');
    $build = new ReflectionMethod($import, 'buildImportData');
    $build->setAccessible(true);
    $data = $build->invoke($import, collect(['job_level_code' => 'GRD00032_KG']));
    $report['mapped_job_level_code'] = $data['job_level_code'] ?? null;

    $model->fill(['job_level_code' => $data['job_level_code'] ?? null]);
    $report['unsaved_model_job_level_code'] = $model->getAttributes()['job_level_code'] ?? null;
    $report['source_GRD00032_exists'] = $db->table('sources')
        ->where('job_level_code', 'GRD00032')->exists();
    $report['source_codes'] = $db->table('sources')
        ->orderBy('job_level_code')->pluck('job_level_code')->all();
    $report['employee_count'] = $db->table($model->getTable())->count();
    $report['employee_null_job_level_count'] = $db->table($model->getTable())
        ->whereNull('job_level_code')->count();
    $report['latest_import'] = $db->table('employee_import_batches')
        ->orderByDesc('created_at')
        ->first(['status', 'total_rows', 'processed', 'inserted', 'updated', 'skipped', 'created_at']);

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage().PHP_EOL);
    exit(1);
}
