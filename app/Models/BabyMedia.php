<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BabyMedia extends Model
{
    protected $table = 'baby_media';

    protected $fillable = [
        'album_id', 'uploaded_by', 'path', 'original_name',
        'mime_type', 'size', 'captured_at'
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }
}
