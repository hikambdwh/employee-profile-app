<?php

use App\Http\Controllers\Mpp\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Mpp\BatchController;
use App\Http\Controllers\Mpp\DashboardController;
use App\Http\Controllers\Mpp\HodDashboardController;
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
            Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
            Route::get('/batches/create', [BatchController::class, 'create'])->name('batches.create');
            Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
            Route::get('/batches/{batch}', [BatchController::class, 'show'])
                ->whereNumber('batch')->name('batches.show');
        });

        Route::get('/hod', [HodDashboardController::class, 'index'])
            ->middleware('can:access-mpp-hod')->name('hod.index');
    });
