<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\BabyMedia;
use App\Models\BabyMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    private function authorizeAlbum(Request $request, Album $album): void
    {
        $member = BabyMember::where('baby_id', $album->baby_id)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($member, 403, 'No tenes acceso a este album.');

        if ($album->type === 'personal' &&
            $album->created_by !== $request->user()->id &&
            $member->role !== 'parent') {
            abort(403, 'Este album personal pertenece a otro familiar.');
        }
    }

    public function index(Request $request, Album $album)
    {
        $this->authorizeAlbum($request, $album);

        return response()->json([
            'data' => $album->media()->with('uploader')->latest()->get(),
        ]);
    }

    public function store(Request $request, Album $album)
    {
        $this->authorizeAlbum($request, $album);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,mp4,mov,webm', 'max:102400'],
            'captured_at' => ['nullable', 'date'],
        ]);

        $file = $data['file'];
        $path = $file->store("private/babies/{$album->baby_id}/albums/{$album->id}");

        $media = BabyMedia::create([
            'album_id' => $album->id,
            'uploaded_by' => $request->user()->id,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'captured_at' => $data['captured_at'] ?? null,
        ]);

        return response()->json(['data' => $media], 201);
    }

    public function download(Request $request, BabyMedia $media)
    {
        $album = $media->album;
        $this->authorizeAlbum($request, $album);

        abort_unless(Storage::disk('local')->exists($media->path), 404);

        return Storage::disk('local')->download($media->path, $media->original_name);
    }

    public function destroy(Request $request, BabyMedia $media)
    {
        $album = $media->album;
        $this->authorizeAlbum($request, $album);

        $member = BabyMember::where('baby_id', $album->baby_id)
            ->where('user_id', $request->user()->id)->first();

        abort_unless(
            $media->uploaded_by === $request->user()->id || $member->role === 'parent',
            403,
            'No tenes permiso para eliminar este archivo.'
        );

        Storage::disk('local')->delete($media->path);
        $media->delete();

        return response()->json(['message' => 'Archivo eliminado.']);
    }
}
