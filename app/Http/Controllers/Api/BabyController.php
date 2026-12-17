<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BabyRequest;
use App\Http\Resources\BabyResource;
use App\Models\Baby;
use App\Services\BabyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BabyController extends Controller
{
    public function __construct(private BabyService $babies) {}

    public function index(Request $request)
    {
        $babies = Baby::whereHas('members', fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderBy('id')->get();

        return BabyResource::collection($babies);
    }

    public function store(BabyRequest $request): JsonResponse
    {
        $baby = $this->babies->create($request->user(), $request->validated());

        return (new BabyResource($baby))->response()->setStatusCode(201);
    }

    public function show(Baby $baby): BabyResource
    {
        Gate::authorize('view', $baby);

        return new BabyResource($baby);
    }

    public function update(BabyRequest $request, Baby $baby): BabyResource
    {
        $baby->update($request->validated());

        return new BabyResource($baby);
    }

    public function destroy(Baby $baby): JsonResponse
    {
        Gate::authorize('manage', $baby);
        $this->babies->delete($baby);

        return response()->json(['message' => 'Perfil eliminado.']);
    }
}
