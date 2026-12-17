<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Baby;
use App\Models\BabyMember;
use App\Models\Album;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BabyController extends Controller
{
    public function index(Request $request)
    {
        $babies = Baby::whereHas('members', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->with('members')->latest()->get();

        return response()->json(['data' => $babies]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $baby = DB::transaction(function () use ($request, $data) {
            $baby = Baby::create([
                ...$data,
                'created_by' => $request->user()->id,
            ]);

            BabyMember::create([
                'baby_id' => $baby->id,
                'user_id' => $request->user()->id,
                'role' => 'parent',
            ]);

            Album::create([
                'baby_id' => $baby->id,
                'created_by' => $request->user()->id,
                'title' => 'Album general',
                'type' => 'general',
            ]);

            Album::create([
                'baby_id' => $baby->id,
                'created_by' => $request->user()->id,
                'title' => 'Mi album',
                'type' => 'personal',
            ]);

            return $baby;
        });

        return response()->json(['data' => $baby], 201);
    }

    public function show(Request $request, Baby $baby)
    {
        $this->ensureMember($request, $baby);

        return response()->json([
            'data' => $baby->load('members', 'albums'),
        ]);
    }

    public function ensureMember(Request $request, Baby $baby): BabyMember
    {
        $member = BabyMember::where('baby_id', $baby->id)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($member, 403, 'No tenes acceso a este perfil.');

        return $member;
    }
}
