<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', [ApiController::class, 'health']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/websites', [ApiController::class, 'websites']);
        Route::post('/websites/{website}/scan', [ApiController::class, 'scan']);
        Route::get('/scans/{scan}', [ApiController::class, 'showScan']);
    });
});
