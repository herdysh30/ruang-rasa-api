<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ArticleController; 
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\RelatedController;
use App\Http\Controllers\RepostController;
use App\Http\Controllers\ShareController;

Route::get('/', function () {
    return view('welcome');
});
Route::prefix('api')->group(function () { // <-- Tambahkan prefix '/api' di sini
    // --- 1. Route Publik API (Dapat Diakses Tanpa Autentikasi) ---
    Route::get('journals', [JournalController::class, 'index'])->middleware('optional_auth');
    Route::get('journals/{id}', [JournalController::class, 'show'])->middleware('optional_auth');
    Route::post('journals', [JournalController::class, 'store'])->middleware('optional_auth', 'throttle:post-journal');
    Route::get('journals/filter', [JournalController::class, 'filterByCategory']);
    Route::get('journals/categories', [JournalController::class, 'getCategories']);

    Route::post('journals/{id}/report', [JournalController::class, 'report']);
    Route::get('journals/{id}/reports', [JournalController::class, 'getReports']);
    Route::post('comments/{id}/report', [CommentController::class, 'reportComment']);

    Route::get('comments/{id}/replies', [CommentController::class, 'getReplies']);
    Route::get('comments/{id}', [CommentController::class, 'show']);

    Route::post('journals/{id}/share', [ShareController::class, 'recordShare']);

    Route::get('articles/categories', [ArticleController::class, 'getCategories']);
    Route::get('articles/filter', [ArticleController::class, 'filterByCategory']);
    Route::get('articles', [ArticleController::class, 'index']);
    Route::get('articles/{id}', [ArticleController::class, 'show']);

    // --- Rute Autentikasi Dasar (Login/Register) ---
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    // Tambahkan juga route /status di sini
    Route::get('/status', [AuthController::class, 'statusCheck']); // <-- Pindahkan status check ke sini

    // --- Rute yang Membutuhkan Autentikasi Admin ---
    // Middleware 'auth:sanctum' dan 'role:admin'
    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('reports', [JournalController::class, 'getAllReports']);
        Route::put('journals/{id}/pull', [JournalController::class, 'pullJournal']);
        Route::get('reposts', [RepostController::class, 'getAllReposts']);
        Route::put('articles/{id}/status', [ArticleController::class, 'updateStatus']);
        Route::get('admin/articles', [ArticleController::class, 'indexAdmin']);
    });

    // --- Rute yang Membutuhkan Autentikasi Umum (General User) ---
    // Middleware 'auth:sanctum'
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::put('/user/profile', [AuthController::class, 'updateProfile']);
        Route::post('/user/generate-username', [AuthController::class, 'generateNewUsername']);
        Route::put('/user/password', [AuthController::class, 'changePassword']);

        Route::apiResource('journals', JournalController::class)->except(['index', 'show', 'store']);

        Route::post('{likableType}/{id}/toggle-like', [RelatedController::class, 'toggleLike']);
        Route::get('users/{userId}/liked-journals', [RelatedController::class, 'getLikedJournalsByUser']);
        Route::get('journals/{journalId}/likers', [RelatedController::class, 'getJournalLikers']);

        Route::post('{commentableType}/{id}/comments', [CommentController::class, 'store'])->middleware('throttle:post-comment');
        Route::put('comments/{id}', [CommentController::class, 'update']);
        Route::delete('comments/{id}', [CommentController::class, 'destroy']);

        Route::post('journals/{id}/toggle-repost', [RepostController::class, 'toggleRepost']);
        Route::get('users/{userId}/reposted-journals', [RepostController::class, 'getRepostedJournalsByUser']);
        Route::get('journals/{journalId}/reposters', [RepostController::class, 'getJournalReposters']);

        Route::post('articles', [ArticleController::class, 'store'])->middleware('throttle:post-article');

        Route::apiResource('articles', ArticleController::class)->except(['index', 'show', 'store']);
    });
});


