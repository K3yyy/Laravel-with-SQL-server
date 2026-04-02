<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProdGmsAssignEmployeeController;
use App\Http\Controllers\GmsReportController;

// ------------------- Employee CRUD -------------------
Route::resource('employees', ProdGmsAssignEmployeeController::class)
    ->only(['index', 'store', 'update', 'destroy']);

// ------------------- Reports -------------------
Route::prefix('reports')->name('reports.')->middleware('auth')->group(function () {
    Route::get('gms', [GmsReportController::class, 'index'])->name('gms');
    Route::get('gms/export', [GmsReportController::class, 'exportExcel'])->name('gms.export');
});

// Redirect old routes (optional)
Route::redirect('/gms-report', '/reports/gms', 301);
Route::redirect('/gms-report/export', '/reports/gms/export', 301);

// ------------------- Authentication -------------------
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
