<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\AlbumType;
use App\Http\Requests\AlbumRequest;
use App\Http\Resources\AlbumResource;
use App\Models\Album;
use App\Models\Baby;
use App\Services\Media\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AlbumController extends Controller
{
    public function index(Request $request, Baby $baby)
    {
        Gate::authorize('view', $baby);

        $albums = $baby->albums()
            ->unless($baby->hasParent($request->user()), fn ($q) => $q->visibleToRelative($request->user()))
            ->withCount('media')->orderBy('id')->get();

        return AlbumResource::collection($albums);
    }

    public function store(AlbumRequest $request, Baby $baby): JsonResponse
    {
        $album = $baby->albums()->create([...$request->validated(), 'type' => AlbumType::Custom, 'created_by' => $request->user()->id]);

        return (new AlbumResource($album))->response()->setStatusCode(201);
    }

    public function show(Baby $baby, Album $album): AlbumResource
    {
        Gate::authorize('view', $album);

        return new AlbumResource($album->loadCount('media'));
    }

    public function update(AlbumRequest $request, Baby $baby, Album $album): AlbumResource
    {
        $album->update($request->validated());

        return new AlbumResource($album);
    }

    public function destroy(Baby $baby, Album $album, MediaService $media): JsonResponse
    {
        Gate::authorize('delete', $album);
        $media->deleteAlbum($album);

        return response()->json(['message' => 'Álbum eliminado. Los archivos que solo estaban en él pasaron al álbum general.']);
    }
}
