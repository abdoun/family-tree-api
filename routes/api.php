<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/captcha', [CaptchaController::class, 'show'])->middleware('throttle:30,1');

    Route::middleware('auth:api')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::delete('/me', [AuthController::class, 'destroy']);

        Route::get('/families/{family}/tree', [FamilyController::class, 'tree']);

        Route::apiResource('/families', FamilyController::class);
        Route::apiResource('/persons', PersonController::class);
        Route::apiResource('/users', UserController::class);
    });
});
