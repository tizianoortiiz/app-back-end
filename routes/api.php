<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BabyController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\AlbumController;
use App\Http\Controllers\Api\MediaController;

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/babies', [BabyController::class, 'index']);
    Route::post('/babies', [BabyController::class, 'store']);
    Route::get('/babies/{baby}', [BabyController::class, 'show']);

    Route::post('/babies/{baby}/invitations', [InvitationController::class, 'store']);
    Route::post('/invitations/accept', [InvitationController::class, 'accept']);

    Route::get('/babies/{baby}/albums', [AlbumController::class, 'index']);
    Route::post('/babies/{baby}/albums', [AlbumController::class, 'store']);
    Route::delete('/albums/{album}', [AlbumController::class, 'destroy']);

    Route::get('/albums/{album}/media', [MediaController::class, 'index']);
    Route::post('/albums/{album}/media', [MediaController::class, 'store']);
    Route::get('/media/{media}/download', [MediaController::class, 'download']);
    Route::delete('/media/{media}', [MediaController::class, 'destroy']);
});
