<?php

use App\Http\Controllers\JournalController;
use Illuminate\Support\Facades\Route;

Route::get('journals/filter', [JournalController::class, 'filterByCategory']);
Route::get('journals/categories', [JournalController::class, 'getCategories']);

Route::post('journals/{id}/report', [JournalController::class, 'report']);
Route::get('journals/{id}/reports', [JournalController::class, 'getReports']);
Route::put('journals/{id}/pull', [JournalController::class, 'pullJournal']);
Route::get('reports', [JournalController::class, 'getAllReports']);



Route::apiResource('journals', JournalController::class);