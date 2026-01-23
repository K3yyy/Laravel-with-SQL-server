<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProdGmsAssignEmployeeController;
use App\Http\Controllers\GmsReportController;

Route::resource('employees', ProdGmsAssignEmployeeController::class)
    ->only(['index', 'store', 'update', 'destroy']);

// routes/web.php

Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('gms', [GmsReportController::class, 'index'])->name('gms');
    Route::get('gms/export', [GmsReportController::class, 'exportExcel'])->name('gms.export');
});


Route::redirect('/gms-report', '/reports/gms', 301);
Route::redirect('/gms-report/export', '/reports/gms/export', 301);
