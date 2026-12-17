<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadMediaRequest;
use App\Http\Resources\BabyMediaResource;
use App\Models\Album;
use App\Models\Baby;
use App\Models\BabyMedia;
use App\Services\Media\MediaService;
use App\Services\Media\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    public function __construct(private MediaService $media) {}

    public function index(Baby $baby, Album $album)
    {
        Gate::authorize('view', $album);

        return BabyMediaResource::collection(
            $album->media()->with('uploader')->orderByDesc('captured_at')->orderByDesc('baby_media.id')->paginate(30),
        );
    }

    public function store(UploadMediaRequest $request, Baby $baby, Album $album): JsonResponse
    {
        $media = $this->media->upload($album, $request->user(), $request->file('file'), $request->validated('captured_at'));

        return (new BabyMediaResource($media))->response()->setStatusCode(201);
    }

    /** Agrega a este álbum un archivo que ya existe. */
    public function attach(Request $request, Baby $baby, Album $album): JsonResponse
    {
        Gate::authorize('contribute', $album);
        $data = $request->validate(['media_id' => ['required', 'integer']]);

        // Solo archivos de este bebé; los que no puede compartir se tratan como inexistentes.
        $media = $baby->media()->find($data['media_id']);
        abort_if(! $media || ! $this->media->canShare($request->user(), $baby, $media), 404);

        $this->media->attach($album, $media);

        return (new BabyMediaResource($media))->response()->setStatusCode(200);
    }

    public function show(Baby $baby, Album $album, BabyMedia $media): BabyMediaResource
    {
        Gate::authorize('view', $album);

        return new BabyMediaResource($media);
    }

    public function download(Request $request, Baby $baby, Album $album, BabyMedia $media, MediaStorage $storage): Response
    {
        Gate::authorize('view', $album);
        abort_unless($storage->exists($media->disk, $media->path), 404, 'El archivo no está disponible.');

        return $storage->response($media->disk, $media->path, $media->original_name, $media->mime_type,
            attachment: ! $request->boolean('inline'));
    }

    public function destroy(Baby $baby, Album $album, BabyMedia $media): JsonResponse
    {
        Gate::authorize('removeMedia', [$album, $media]);
        $purged = $this->media->removeFromAlbum($album, $media);

        return response()->json([
            'message' => $purged ? 'Archivo eliminado definitivamente.' : 'Archivo quitado de este álbum.',
            'data' => ['permanently_deleted' => $purged],
        ]);
    }
}
