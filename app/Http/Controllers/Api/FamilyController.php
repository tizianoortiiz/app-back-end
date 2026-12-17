<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BabyMemberResource;
use App\Models\Baby;
use App\Models\BabyMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class FamilyController extends Controller
{
    public function index(Baby $baby)
    {
        Gate::authorize('view', $baby);

        return BabyMemberResource::collection($baby->members()->with('user')->orderBy('id')->get());
    }

    public function destroy(Baby $baby, BabyMember $member): JsonResponse
    {
        Gate::authorize('manage', $baby);
        // Protege al creador y garantiza que el bebé nunca quede sin madre/padre.
        abort_if($member->user_id === $baby->created_by, 422, 'No se puede quitar a quien creó el perfil.');

        $member->delete();

        return response()->json(['message' => 'Miembro eliminado.']);
    }
}
