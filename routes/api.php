<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\JournalController;
use Illuminate\Support\Facades\Route;

Route::get('journals', [JournalController::class, 'index']);
Route::get('journals/{id}', [JournalController::class, 'show']);
Route::post('journals', [JournalController::class, 'store'])->middleware('optional_auth');
Route::get('journals/filter', [JournalController::class, 'filterByCategory']);
Route::get('journals/categories', [JournalController::class, 'getCategories']);

Route::post('journals/{id}/report', [JournalController::class, 'report']);
Route::get('journals/{id}/reports', [JournalController::class, 'getReports']);

// Autentikasi
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('reports', [JournalController::class, 'getAllReports']);
    Route::put('journals/{id}/pull', [JournalController::class, 'pullJournal']);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::apiResource('journals', JournalController::class)->except(['index', 'show', 'store']);
});
