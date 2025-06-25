<?php

use App\Http\Controllers\JournalController;
use Illuminate\Support\Facades\Route;

Route::get('journals/filter', [JournalController::class, 'filterByCategory']);
Route::get('journals/categories', [JournalController::class, 'getCategories']);

Route::apiResource('journals', JournalController::class);