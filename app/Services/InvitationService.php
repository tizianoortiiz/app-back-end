<?php

namespace App\Services;

use App\Models\Baby;
use App\Models\BabyInvitation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationService
{
    public const LIFETIME_DAYS = 7;

    public function __construct(private BabyService $babies) {}

    /** @return array{0: BabyInvitation, 1: string} La invitación y el token en claro. */
    public function create(Baby $baby, User $inviter, ?string $email, string $role): array
    {
        $token = Str::random(64); // usa random_bytes()

        if ($email !== null) {
            $isMember = $baby->members()->whereHas('user', fn ($q) => $q->where('email', $email))->exists();
            abort_if($isMember, 409, 'Esa persona ya es miembro de la familia.');

            // Las invitaciones vencidas dejan de bloquear una nueva.
            $baby->invitations()->where('pending_email', $email)->where('expires_at', '<=', now())
                ->update(['pending_email' => null]);
        }

        try {
            $invitation = $baby->invitations()->create([
                'invited_by' => $inviter->id,
                'email' => $email,
                'pending_email' => $email,
                'role' => $role,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(self::LIFETIME_DAYS),
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Ya existe una invitación pendiente para ese email. Revocala para generar otra.');
        }

        return [$invitation, $token];
    }

    public function accept(User $user, string $token): Baby
    {
        return DB::transaction(function () use ($user, $token) {
            // El bloqueo de fila serializa dos aceptaciones simultáneas del mismo token.
            $invitation = BabyInvitation::where('token_hash', hash('sha256', $token))->lockForUpdate()->first();

            abort_if(! $invitation, 404, 'La invitación no existe.');
            abort_if($invitation->email !== null && $invitation->email !== Str::lower($user->email), 403,
                'Esta invitación fue enviada a otro email.');
            abort_if($invitation->accepted_at !== null, 409, 'La invitación ya fue utilizada.');
            abort_if($invitation->expires_at->isPast(), 410, 'La invitación venció.');

            $baby = $invitation->baby;
            abort_if($baby->members()->where('user_id', $user->id)->exists(), 409, 'Ya sos miembro de esta familia.');

            $this->babies->addMember($baby, $user, $invitation->role);

            $invitation->forceFill(['accepted_at' => now(), 'accepted_by' => $user->id, 'pending_email' => null])->save();

            return $baby;
        }, attempts: 3);
    }
}
