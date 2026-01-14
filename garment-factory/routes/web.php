<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProdGmsAssignEmployeeController;
use App\Http\Controllers\CompareReportsController;

// ────────────────────────────────────────────────
// Employees CRUD (resource-like routes)
// ────────────────────────────────────────────────
Route::resource('employees', ProdGmsAssignEmployeeController::class)
    ->only(['index', 'store', 'update', 'destroy']);

// Alternative (if you prefer explicit routes like your original):
// Route::get('/employees',          [ProdGmsAssignEmployeeController::class, 'index'])->name('employees.index');
// Route::post('/employees',         [ProdGmsAssignEmployeeController::class, 'store'])->name('employees.store');
// Route::put('/employees/{id}',     [ProdGmsAssignEmployeeController::class, 'update'])->name('employees.update');
// Route::delete('/employees/{id}',  [ProdGmsAssignEmployeeController::class, 'destroy'])->name('employees.destroy');

// ────────────────────────────────────────────────
// Reports group (prefixed + named consistently)
// ────────────────────────────────────────────────
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('compare-progress', [CompareReportsController::class, 'index'])
        ->name('reports.compare-progress');
});
