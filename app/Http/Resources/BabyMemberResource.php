<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BabyMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $seesEmail = $this->user_id === $request->user()->id || $request->route('baby')->hasParent($request->user());

        return [
            'id' => $this->id,
            'baby_id' => $this->baby_id,
            'role' => $this->role,
            'joined_at' => $this->joined_at,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->when($seesEmail, $this->user->email),
            ],
        ];
    }
}
