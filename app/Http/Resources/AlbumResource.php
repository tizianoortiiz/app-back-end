<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlbumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'baby_id' => $this->baby_id,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'owner_id' => $this->owner_id,
            'media_count' => $this->whenCounted('media'),
            'created_at' => $this->created_at,
        ];
    }
}
