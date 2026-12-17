<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrato de almacenamiento. Para Cloudinary o S3 alcanza con otra implementación
 * enlazada en AppServiceProvider; los controladores no cambian.
 */
interface MediaStorage
{
    /** Nombre del backend donde se guardan los archivos nuevos. */
    public function name(): string;

    /** @return string Identificador interno del archivo guardado. */
    public function store(UploadedFile $file, string $directory): string;

    public function exists(string $disk, string $path): bool;

    public function delete(string $disk, string $path): void;

    public function response(string $disk, string $path, string $filename, string $mime, bool $attachment): Response;
}
