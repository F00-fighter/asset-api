<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LoanController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/assets', [AssetController::class, 'index'])
        ->middleware('cache.headers:private;no_cache;etag');
    Route::post('/assets', [AssetController::class, 'store'])->middleware('can:admin');
    Route::patch('/assets/{asset}', [AssetController::class, 'update'])->middleware('can:admin');
    Route::apiResource('loans', LoanController::class)->only(['index', 'store', 'update']);
});