<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\SalesDataController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SalesDataController::class, 'dashboard'])->name('dashboard');
Route::post('/import', [ImportController::class, 'upload'])->name('import.upload');
Route::get('/api/sales-data', [SalesDataController::class, 'apiIndex'])->name('api.sales-data');
Route::get('/api/chart-data', [SalesDataController::class, 'apiChartData'])->name('api.chart-data');
Route::get('/export/csv', [ExportController::class, 'exportCsv'])->name('export.csv');
