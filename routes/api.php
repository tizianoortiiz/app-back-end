<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BabyController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\AlbumController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\FamilyController;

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
    Route::apiResource('babies', BabyController::class)->whereNumber('baby');

    // scopeBindings: el miembro debe pertenecer al bebé de la URL.
    Route::prefix('babies/{baby}')->whereNumber(['baby', 'member', 'invitation'])->scopeBindings()->group(function () {
        Route::get('/family', [FamilyController::class, 'index']);
        Route::delete('/family/{member}', [FamilyController::class, 'destroy']);

        Route::get('/invitations', [InvitationController::class, 'index']);
        Route::post('/invitations', [InvitationController::class, 'store']);
        Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy']);
    });

    Route::post('/invitations/accept', [InvitationController::class, 'accept'])->middleware('throttle:invitations');

    Route::get('/babies/{baby}/albums', [AlbumController::class, 'index']);
    Route::post('/babies/{baby}/albums', [AlbumController::class, 'store']);
    Route::delete('/albums/{album}', [AlbumController::class, 'destroy']);

    Route::get('/albums/{album}/media', [MediaController::class, 'index']);
    Route::post('/albums/{album}/media', [MediaController::class, 'store']);
    Route::get('/media/{media}/download', [MediaController::class, 'download']);
    Route::delete('/media/{media}', [MediaController::class, 'destroy']);
});
