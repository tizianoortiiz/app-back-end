<?php

namespace App\Services\Media;

use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** Implementación sobre discos de Laravel (local privado hoy; S3 cambiando MEDIA_DISK). */
class FilesystemMediaStorage implements MediaStorage
{
    public function name(): string
    {
        return config('media.disk');
    }

    public function store(UploadedFile $file, string $directory): string
    {
        $name = Str::uuid().'.'.Str::lower($file->getClientOriginalExtension());
        $path = Storage::disk($this->name())->putFileAs($directory, $file, $name);

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        return $path;
    }

    public function exists(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($path);
    }

    public function delete(string $disk, string $path): void
    {
        if (! Storage::disk($disk)->delete($path)) {
            throw new RuntimeException('No se pudo borrar el archivo.');
        }
    }

    public function response(string $disk, string $path, string $filename, string $mime, bool $attachment): Response
    {
        $filesystem = Storage::disk($disk);
        $disposition = $attachment ? 'attachment' : 'inline';
        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        if ($filesystem instanceof LocalFilesystemAdapter) {
            // BinaryFileResponse admite peticiones Range, necesarias para reproducir video.
            $response = response()->file($filesystem->path($path), $headers);
            $fallback = str_replace('%', '', Str::ascii($filename)) ?: 'archivo';
            $response->setContentDisposition($disposition, $filename, $fallback);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        }

        return $filesystem->response($path, $filename, $headers, $disposition);
    }
}
