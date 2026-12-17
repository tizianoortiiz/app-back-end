<?php

namespace App\Policies;

use App\Enums\AlbumType;
use App\Models\Album;
use App\Models\BabyMedia;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AlbumPolicy
{
    public function view(User $user, Album $album): Response
    {
        if (! $album->baby->membershipFor($user)) {
            return Response::denyAsNotFound();
        }

        if ($album->type !== AlbumType::Personal || $album->owner_id === $user->id || $album->baby->hasParent($user)) {
            return Response::allow();
        }

        return Response::deny('No tenés acceso a este álbum personal.');
    }

    /** Agregar archivos: en un álbum personal, solo su propietario. */
    public function contribute(User $user, Album $album): Response
    {
        $view = $this->view($user, $album);

        if ($view->denied() || $album->type !== AlbumType::Personal || $album->owner_id === $user->id) {
            return $view;
        }

        return Response::deny('Solo su propietario puede modificar este álbum personal.');
    }

    public function update(User $user, Album $album): Response
    {
        $view = $this->view($user, $album);

        if ($view->denied()) {
            return $view;
        }

        $allowed = $album->type === AlbumType::Personal
            ? $album->owner_id === $user->id
            : $album->baby->hasParent($user);

        return $allowed ? Response::allow() : Response::deny('No tenés permiso para modificar este álbum.');
    }

    /** Solo se eliminan álbumes personalizados. */
    public function delete(User $user, Album $album): Response
    {
        $view = $this->view($user, $album);

        if ($view->denied()) {
            return $view;
        }

        if ($album->type !== AlbumType::Custom) {
            return Response::deny('Los álbumes general y personales no se pueden eliminar.');
        }

        return $album->baby->hasParent($user)
            ? Response::allow()
            : Response::deny('Solo la madre o el padre pueden eliminar álbumes.');
    }

    public function removeMedia(User $user, Album $album, BabyMedia $media): Response
    {
        $contribute = $this->contribute($user, $album);

        if ($contribute->denied()) {
            return $contribute;
        }

        $allowed = $media->uploaded_by === $user->id
            || $album->owner_id === $user->id
            || $album->baby->hasParent($user);

        return $allowed ? Response::allow() : Response::deny('No tenés permiso para eliminar este archivo.');
    }
}
