<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BabyMediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $params = ['baby' => $this->baby_id, 'album' => $request->route('album')->id, 'media' => $this->id];

        return [
            'id' => $this->id,
            'type' => $this->type,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'captured_at' => $this->captured_at,
            'uploaded_by' => ['id' => $this->uploader->id, 'name' => $this->uploader->name],
            'download_url' => route('media.download', $params),
            'created_at' => $this->created_at,
        ];
    }
}
