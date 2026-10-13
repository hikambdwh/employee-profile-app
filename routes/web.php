<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeExcelImportController;
use App\Http\Controllers\EmployeeFormController;
use App\Http\Controllers\HrFormController;
use App\Http\Controllers\ProgressReportController;
use App\Http\Controllers\EmployeeExportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SetPicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Entry point setelah login
|--------------------------------------------------------------------------
*/

Route::view(
  '/attendance-preview',
  'attendance.division-preview'
);
Route::view(
  '/all-attendance-preview',
  'attendance.all-division-attendance'
);

Route::get('/', function (Request $request) {
  $user = $request->user();

  if (in_array($user->role, ['admin', 'od'], true)) {
    return redirect()->route('dashboard');
  }

  if ($user->role === 'employee') {
    return redirect()->route('employee.form');
  }

  abort(403, 'Akun belum memiliki role yang valid.');
})
  ->middleware('auth')
  ->name('home');

/*
|--------------------------------------------------------------------------
| Admin / OD
|--------------------------------------------------------------------------
*/

Route::middleware([
  'auth',
  'can:access-admin-pages',
  'office.network',
])->group(function () {
  Route::get(
    '/dashboard',
    [DashboardController::class, 'index']
  )->name('dashboard');

  Route::get(
    '/progress-report/{source}/not-completed',
    [ProgressReportController::class, 'sourceNotCompletedEmployees']
  )->name('progress-report.source-not-completed');

  Route::get(
    '/progress-report/{source}/group/{groupCode}',
    [ProgressReportController::class, 'groupEmployees']
  )->name('progress-report.group-employees');


  Route::get(
    '/progress-report/{source}',
    [ProgressReportController::class, 'source']
  )->name('progress-report.source');

  Route::get('/progress-report', [ProgressReportController::class, 'index'])
    ->name('progress-report.index');

  Route::get(
    '/progress-report/{source}',
    [ProgressReportController::class, 'source']
  )->name('progress-report.source');

  Route::get(
    '/dashboard/employees/export',
    EmployeeExportController::class
  )->name('dashboard.employee-export');

  Route::get(
    '/dashboard/employees/{employeeId}/details',
    [DashboardController::class, 'employeeDetails']
  )->name('dashboard.employee-details');

  Route::get(
    '/set-pic',
    [SetPicController::class, 'show']
  )->name('set-pic.index');

  Route::post(
    '/set-pic/assign',
    [SetPicController::class, 'assign']
  )->name('set-pic.assign');

  Route::get(
    '/set-pic/download',
    [SetPicController::class, 'download']
  )->name('set-pic.download');

  Route::post(
    '/set-pic/upload',
    [SetPicController::class, 'upload']
  )->name('set-pic.upload');

  Route::get(
    '/employee-import',
    [EmployeeExcelImportController::class, 'create']
  )->name('employee.import.create');

  Route::post(
    '/employee-import/start',
    [EmployeeExcelImportController::class, 'startImport']
  )->name('employee.import.start');

  Route::post(
    '/employee-import/chunk',
    [EmployeeExcelImportController::class, 'processImportChunk']
  )->name('employee.import.chunk');

  Route::post(
    '/employee-import/finish',
    [EmployeeExcelImportController::class, 'finishImport']
  )->name('employee.import.finish');

  Route::post(
    '/synchronize-account/start',
    [EmployeeExcelImportController::class, 'startSynchronization']
  )->name('employee.accounts.synchronize.start');

  Route::post(
    '/synchronize-account/chunk',
    [EmployeeExcelImportController::class, 'synchronizeChunk']
  )->name('employee.accounts.synchronize.chunk');

  Route::get(
    '/hr-form',
    [HrFormController::class, 'index']
  )->name('hr-form.index');

  Route::get(
    '/hr-form/{employeeId}/edit',
    [HrFormController::class, 'edit']
  )->name('hr-form.edit');

  Route::put(
    '/hr-form/{employee}/personal',
    [HrFormController::class, 'updatePersonal']
  )->name('hr-form.update-personal');

  Route::put(
    '/hr-form/{employeeId}',
    [HrFormController::class, 'update']
  )->name('hr-form.update');

  Route::get(
    '/hr-form/{employeeId}/document/{type}',
    [EmployeeFormController::class, 'adminDocument']
  )->where(
    'type',
    'ijazah|ktp|kk|npwp'
  )->name('hr-form.document');
});

/*
|--------------------------------------------------------------------------
| Employee
|--------------------------------------------------------------------------
*/

Route::middleware([
  'auth',
  'can:access-employee-form',
])->group(function () {
  Route::get(
    '/form',
    [EmployeeFormController::class, 'show']
  )->name('employee.form');

  Route::post(
    '/form',
    [EmployeeFormController::class, 'submit']
  )->name('employee.form.submit');

  Route::post(
    '/employee/form/save-step',
    [EmployeeFormController::class, 'saveStep']
  )->name('employee.form.save-step');

  Route::get(
    '/employee/form/document/{type}',
    [
      EmployeeFormController::class,
      'document',
    ]
  )->where(
    'type',
    'ijazah|ktp|kk|npwp'
  )->name(
    'employee.form.document'
  );
});

require __DIR__ . '/auth.php';
