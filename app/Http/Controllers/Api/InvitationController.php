<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Baby;
use App\Models\BabyMember;
use App\Models\BabyInvitation;
use App\Models\Album;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function store(Request $request, Baby $baby)
    {
        $member = BabyMember::where('baby_id', $baby->id)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($member && $member->role === 'parent', 403, 'Solo un padre puede invitar familiares.');

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
            'role' => ['required', 'in:parent,grandparent,uncle_aunt,godparent,family'],
        ]);

        $plainToken = Str::random(64);

        $invitation = BabyInvitation::create([
            'baby_id' => $baby->id,
            'invited_by' => $request->user()->id,
            'email' => $data['email'] ?? null,
            'role' => $data['role'],
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(7),
        ]);

        return response()->json([
            'message' => 'Invitacion creada. Compartí este token por un canal privado.',
            'invitation_id' => $invitation->id,
            'token' => $plainToken,
            'expires_at' => $invitation->expires_at,
        ], 201);
    }

    public function accept(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $invitation = BabyInvitation::where('token_hash', hash('sha256', $data['token']))
            ->whereNull('accepted_at')
            ->first();

        abort_unless($invitation, 404, 'La invitacion no existe o ya fue utilizada.');
        abort_if($invitation->expires_at && $invitation->expires_at->isPast(), 410, 'La invitacion vencio.');

        if ($invitation->email) {
            abort_unless(
                strtolower($invitation->email) === strtolower($request->user()->email),
                403,
                'La invitacion corresponde a otro correo.'
            );
        }

        DB::transaction(function () use ($request, $invitation) {
            BabyMember::firstOrCreate(
                [
                    'baby_id' => $invitation->baby_id,
                    'user_id' => $request->user()->id,
                ],
                ['role' => $invitation->role]
            );

            Album::firstOrCreate(
                [
                    'baby_id' => $invitation->baby_id,
                    'created_by' => $request->user()->id,
                    'type' => 'personal',
                ],
                ['title' => 'Mi album']
            );

            $invitation->update(['accepted_at' => now()]);
        });

        return response()->json(['message' => 'Invitacion aceptada. Ya tenes acceso al perfil.']);
    }
}
