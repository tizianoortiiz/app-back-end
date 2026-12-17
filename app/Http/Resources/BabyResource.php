<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BabyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'birth_date' => $this->birth_date?->toDateString(),
            'gender' => $this->gender,
            'created_by' => $this->created_by,
            'my_role' => $this->membershipFor($request->user())?->role,
            'created_at' => $this->created_at,
        ];
    }
}
