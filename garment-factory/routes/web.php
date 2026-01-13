<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProdGmsAssignEmployeeController;

Route::get('/employees', [ProdGmsAssignEmployeeController::class, 'index'])->name('employees.index');
Route::post('/employees', [ProdGmsAssignEmployeeController::class, 'store'])->name('employees.store');
Route::put('/employees/{id}', [ProdGmsAssignEmployeeController::class, 'update'])->name('employees.update');
Route::delete('/employees/{id}', [ProdGmsAssignEmployeeController::class, 'destroy'])->name('employees.destroy');

