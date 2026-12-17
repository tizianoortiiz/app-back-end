<?php

use App\Http\Controllers\Api\AlbumController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BabyController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::post('invitations/accept', [InvitationController::class, 'accept'])->middleware('throttle:invitations');

    Route::apiResource('babies', BabyController::class)->whereNumber('baby');

    // scopeBindings: cada ID hijo debe pertenecer a su padre, si no responde 404 (evita IDOR).
    Route::prefix('babies/{baby}')->whereNumber(['baby', 'album', 'media', 'member', 'invitation'])->scopeBindings()->group(function () {
        Route::get('family', [FamilyController::class, 'index']);
        Route::delete('family/{member}', [FamilyController::class, 'destroy']);

        Route::get('invitations', [InvitationController::class, 'index']);
        Route::post('invitations', [InvitationController::class, 'store']);
        Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy']);

        Route::apiResource('albums', AlbumController::class);

        Route::get('albums/{album}/media', [MediaController::class, 'index']);
        Route::post('albums/{album}/media', [MediaController::class, 'store']);
        Route::post('albums/{album}/media/attach', [MediaController::class, 'attach']);
        Route::get('albums/{album}/media/{media}', [MediaController::class, 'show']);
        Route::get('albums/{album}/media/{media}/download', [MediaController::class, 'download'])->name('media.download');
        Route::delete('albums/{album}/media/{media}', [MediaController::class, 'destroy']);
    });
});
