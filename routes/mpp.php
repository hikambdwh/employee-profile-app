<?php

use App\Http\Controllers\Mpp\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Mpp\BatchController;
use App\Http\Controllers\Mpp\UserManagementController;
use App\Http\Controllers\Mpp\PreparationController;
use App\Http\Controllers\Mpp\DashboardController;
use App\Http\Controllers\Mpp\HodDashboardController;
use App\Http\Controllers\Mpp\HodPositionController;
use App\Http\Controllers\Mpp\ChangeLogController;
use App\Http\Controllers\Mpp\ScopeSubmissionController;
use App\Http\Controllers\Mpp\ImportController;
use Illuminate\Support\Facades\Route;

Route::prefix('mpp')->name('mpp.')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('guest')->name('login.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('auth')->name('logout');
});

Route::prefix('mpp')->name('mpp.')
    ->middleware(['auth', 'can:access-mpp', 'office.network'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::middleware('can:manage-mpp')->group(function () {
            Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
            Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
            Route::post('/users/{user}/roles', [UserManagementController::class, 'grant'])->whereNumber('user')->name('users.grant');
            Route::delete('/users/{user}/roles/{role}', [UserManagementController::class, 'revoke'])->whereNumber('user')->name('users.revoke');
            Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
            Route::get('/batches/create', [BatchController::class, 'create'])->name('batches.create');
            Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
            Route::post('/batches/{batch}/imports', [ImportController::class, 'store'])->name('imports.store');
            Route::get('/batches/{batch}/imports/{import}', [ImportController::class, 'show'])->name('imports.show');
            Route::post('/batches/{batch}/imports/{import}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
            Route::get('/batches/{batch}/positions', [ImportController::class, 'positions'])->name('positions.index');
            Route::get('/batches/{batch}/submissions', [ScopeSubmissionController::class, 'index'])->name('batches.submissions');
            Route::post('/batches/{batch}/submissions/{assignment}/reopen', [ScopeSubmissionController::class, 'reopen'])->whereNumber('assignment')->name('batches.submissions.reopen');
            Route::get('/batches/{batch}/changes', [ChangeLogController::class, 'index'])->name('batches.changes');
            Route::get('/batches/{batch}/assignments', [PreparationController::class, 'index'])->name('assignments.index');
            Route::put('/batches/{batch}/assignments', [PreparationController::class, 'save'])->name('assignments.save');
            Route::post('/batches/{batch}/publish', [PreparationController::class, 'publish'])->name('batches.publish');
            Route::get('/batches/{batch}', [BatchController::class, 'show'])
                ->whereNumber('batch')->name('batches.show');
        });

        Route::get('/hod', [HodDashboardController::class, 'index'])
            ->middleware('can:access-mpp-hod')->name('hod.index');
        Route::get('/hod/batches/{batch}', [HodDashboardController::class, 'show'])
            ->middleware('can:access-mpp-hod')->name('hod.batches.show');

        Route::post('/hod/batches/{batch}/submissions/all', [ScopeSubmissionController::class, 'submitAll'])
            ->middleware('can:access-mpp-hod')->name('hod.submissions.all');

        Route::post('/hod/batches/{batch}/submissions/{assignment}', [ScopeSubmissionController::class, 'submit'])
            ->middleware('can:access-mpp-hod')->whereNumber('assignment')->name('hod.submissions.submit');

        Route::prefix('hod/batches/{batch}/positions')->name('hod.positions.')
            ->middleware('can:access-mpp-hod')->group(function () {
                Route::get('/workbook', [HodPositionController::class, 'download'])->name('download');
                Route::post('/workbook', [HodPositionController::class, 'upload'])->name('upload');
                Route::patch('/{position}', [HodPositionController::class, 'updateCells'])->whereNumber('position')->name('cells');
                Route::get('/create', [HodPositionController::class, 'create'])->name('create');
                Route::post('/', [HodPositionController::class, 'store'])->name('store');
                Route::get('/{position}/edit', [HodPositionController::class, 'edit'])->whereNumber('position')->name('edit');
                Route::put('/{position}/replace', [HodPositionController::class, 'replace'])->whereNumber('position')->name('replace');
                Route::put('/{position}/monthly', [HodPositionController::class, 'monthly'])->whereNumber('position')->name('monthly');
                Route::delete('/{position}', [HodPositionController::class, 'destroy'])->whereNumber('position')->name('destroy');
            });
    });
