<?php

namespace App\Providers;

use App\Services\Media\FilesystemMediaStorage;
use App\Services\Media\MediaStorage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaStorage::class, FilesystemMediaStorage::class);
    }

    public function boot(): void
    {
        // Disco privado para fotos y videos: sin URL pública ni rutas de servicio.
        if (! config('filesystems.disks.media')) {
            config(['filesystems.disks.media' => [
                'driver' => 'local',
                'root' => storage_path('app/media'),
                'visibility' => 'private',
                'throw' => false,
            ]]);
        }

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('invitations', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
