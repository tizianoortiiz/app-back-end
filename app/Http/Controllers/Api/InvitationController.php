<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvitationRequest;
use App\Http\Resources\BabyInvitationResource;
use App\Http\Resources\BabyResource;
use App\Models\Baby;
use App\Models\BabyInvitation;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations) {}

    public function index(Baby $baby)
    {
        Gate::authorize('manage', $baby);

        return BabyInvitationResource::collection($baby->invitations()->latest('id')->get());
    }

    public function store(InvitationRequest $request, Baby $baby): JsonResponse
    {
        [$invitation, $token] = $this->invitations->create(
            $baby, $request->user(), $request->validated('email'), $request->validated('role'),
        );

        return (new BabyInvitationResource($invitation))
            ->additional(['token' => $token, 'message' => 'Guardá el token: no se vuelve a mostrar.'])
            ->response()->setStatusCode(201);
    }

    public function destroy(Baby $baby, BabyInvitation $invitation): JsonResponse
    {
        Gate::authorize('manage', $baby);
        abort_if($invitation->accepted_at !== null, 409, 'La invitación ya fue utilizada.');
        $invitation->delete();

        return response()->json(['message' => 'Invitación revocada.']);
    }

    public function accept(Request $request): BabyResource
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:64']]);

        return new BabyResource($this->invitations->accept($request->user(), $data['token']));
    }
}
