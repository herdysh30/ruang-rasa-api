<?php

use App\Http\Controllers\JournalController;
use Illuminate\Support\Facades\Route;


Route::apiResource('journals', JournalController::class);