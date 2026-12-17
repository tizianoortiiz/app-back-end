<?php

namespace App\Services\Media;

use App\Enums\AlbumType;
use App\Models\Album;
use App\Models\Baby;
use App\Models\BabyMedia;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class MediaService
{
    public function __construct(private MediaStorage $storage) {}

    public function upload(Album $album, User $user, UploadedFile $file, ?string $capturedAt): BabyMedia
    {
        $attributes = [
            'uploaded_by' => $user->id,
            'disk' => $this->storage->name(),
            'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), -200),
            'mime_type' => $file->getMimeType(),
            'type' => Str::startsWith($file->getMimeType(), 'video/') ? 'video' : 'photo',
            'size' => $file->getSize(),
            'captured_at' => $capturedAt ? Carbon::parse($capturedAt)->utc() : $this->exifDate($file),
        ];
        $attributes['path'] = $this->storage->store($file, 'babies/'.$album->baby_id);

        try {
            return DB::transaction(function () use ($album, $attributes) {
                Baby::whereKey($album->baby_id)->lockForUpdate()->firstOrFail();
                $media = $album->baby->media()->create($attributes);
                $album->media()->attach($media->id);

                return $media;
            });
        } catch (Throwable $e) {
            $this->deleteFile($attributes['disk'], $attributes['path']);
            throw $e;
        }
    }

    /** Muestra un archivo existente en otro álbum sin duplicarlo. */
    public function attach(Album $target, BabyMedia $media): void
    {
        DB::transaction(function () use ($target, $media) {
            BabyMedia::whereKey($media->id)->lockForUpdate()->firstOrFail();
            $target->media()->syncWithoutDetaching([$media->id]);
        });
    }

    /**
     * Puede compartir quien subió el archivo, o la madre/padre si ya está en un álbum
     * no personal (así no se expone contenido del álbum personal de un familiar).
     */
    public function canShare(User $user, Baby $baby, BabyMedia $media): bool
    {
        if ($media->uploaded_by === $user->id) {
            return true;
        }

        return $baby->hasParent($user)
            && $media->albums()->where('type', '!=', AlbumType::Personal->value)->exists();
    }

    /** @return bool true si el archivo se eliminó definitivamente. */
    public function removeFromAlbum(Album $album, BabyMedia $media): bool
    {
        $purged = DB::transaction(function () use ($album, $media) {
            BabyMedia::whereKey($media->id)->lockForUpdate()->firstOrFail();
            $album->media()->detach($media->id);

            if ($media->albums()->exists()) {
                return false;
            }

            $media->delete();

            return true;
        });

        if ($purged) {
            $this->deleteFile($media->disk, $media->path);
        }

        return $purged;
    }

    /** Al borrar un álbum, los archivos que solo estaban ahí pasan al general. */
    public function deleteAlbum(Album $album): void
    {
        DB::transaction(function () use ($album) {
            Baby::whereKey($album->baby_id)->lockForUpdate()->firstOrFail();
            $orphans = $album->media()->whereDoesntHave('albums', fn ($q) => $q->where('albums.id', '!=', $album->id))
                ->pluck('baby_media.id');
            $general = $album->baby->albums()->where('type', AlbumType::General->value)->firstOrFail();
            $general->media()->syncWithoutDetaching($orphans->all());
            $album->delete();
        });
    }

    public function deleteFile(string $disk, string $path): void
    {
        try {
            $this->storage->delete($disk, $path);
        } catch (Throwable $e) {
            report($e); // queda en el log para limpieza manual
        }
    }

    private function exifDate(UploadedFile $file): ?Carbon
    {
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return null;
        }

        try {
            $value = @exif_read_data($file->getRealPath())['DateTimeOriginal'] ?? null;

            return $value ? Carbon::createFromFormat('Y:m:d H:i:s', $value) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
