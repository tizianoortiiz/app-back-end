<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\BabyMember;
use Illuminate\Http\Request;

class AlbumController extends Controller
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

    public function index(Request $request, int $baby)
    {
        $member = BabyMember::where('baby_id', $baby)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($member, 403, 'No tenes acceso a este perfil.');

        $albums = Album::where('baby_id', $baby)
            ->where(function ($query) use ($request, $member) {
                $query->where('type', '!=', 'personal')
                    ->orWhere('created_by', $request->user()->id);

                if ($member->role === 'parent') {
                    $query->orWhere('type', 'personal');
                }
            })->withCount('media')->get();

        return response()->json(['data' => $albums]);
    }

    public function store(Request $request, int $baby)
    {
        $member = BabyMember::where('baby_id', $baby)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($member && $member->role === 'parent', 403, 'Solo los padres pueden crear albumes compartidos.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
        ]);

        $album = Album::create([
            'baby_id' => $baby,
            'created_by' => $request->user()->id,
            'title' => $data['title'],
            'type' => 'custom',
        ]);

        return response()->json(['data' => $album], 201);
    }

    public function destroy(Request $request, Album $album)
    {
        $this->authorizeAlbum($request, $album);

        abort_if($album->type === 'general', 422, 'El album general no se puede eliminar.');

        $member = BabyMember::where('baby_id', $album->baby_id)
            ->where('user_id', $request->user()->id)->first();

        abort_unless(
            $album->created_by === $request->user()->id || $member->role === 'parent',
            403,
            'No tenes permiso para eliminar este album.'
        );

        $album->delete();

        return response()->json(['message' => 'Album eliminado.']);
    }
}
