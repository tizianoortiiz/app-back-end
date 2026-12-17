<?php

namespace App\Services;

use App\Enums\AlbumType;
use App\Enums\Role;
use App\Models\Album;
use App\Models\Baby;
use App\Models\User;
use App\Services\Media\MediaService;
use Illuminate\Support\Facades\DB;

class BabyService
{
    public function __construct(private MediaService $media) {}

    public function create(User $creator, array $data): Baby
    {
        return DB::transaction(function () use ($creator, $data) {
            $baby = new Baby($data);
            $baby->created_by = $creator->id;
            $baby->save();

            $baby->albums()->create([
                'type' => AlbumType::General,
                'system_key' => AlbumType::General->value,
                'title' => 'Álbum general',
                'created_by' => $creator->id,
            ]);
            $this->addMember($baby, $creator, Role::Parent);

            return $baby;
        });
    }

    /** Agrega al miembro y su álbum personal. Debe llamarse dentro de una transacción. */
    public function addMember(Baby $baby, User $user, Role $role): void
    {
        $baby->members()->create(['user_id' => $user->id, 'role' => $role, 'joined_at' => now()]);
        $this->personalAlbum($baby, $user);
    }

    /** Si la persona ya había sido miembro, recupera su álbum anterior. */
    private function personalAlbum(Baby $baby, User $user): Album
    {
        return $baby->albums()->firstOrCreate(
            ['system_key' => 'personal:'.$user->id],
            ['type' => AlbumType::Personal, 'owner_id' => $user->id, 'created_by' => $user->id, 'title' => mb_substr('Álbum de '.$user->name, 0, 120)],
        );
    }

    /** Elimina el bebé (la base borra en cascada) y luego sus archivos físicos. */
    public function delete(Baby $baby): void
    {
        $files = DB::transaction(function () use ($baby) {
            Baby::whereKey($baby->id)->lockForUpdate()->firstOrFail();
            $files = $baby->media()->get(['disk', 'path']);
            $baby->delete();

            return $files;
        });

        // Después del commit: si la transacción falla no se pierde ningún archivo.
        $files->each(fn ($file) => $this->media->deleteFile($file->disk, $file->path));
    }
}
