<?php

namespace App\Policies;

use App\Models\Baby;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BabyPolicy
{
    /** A quien no es miembro se le responde 404 para no revelar que el bebé existe. */
    public function view(User $user, Baby $baby): Response
    {
        return $baby->membershipFor($user) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Operaciones exclusivas de madre/padre. */
    public function manage(User $user, Baby $baby): Response
    {
        if (! $baby->membershipFor($user)) {
            return Response::denyAsNotFound();
        }

        return $baby->hasParent($user)
            ? Response::allow()
            : Response::deny('Solo la madre o el padre pueden realizar esta acción.');
    }
}
