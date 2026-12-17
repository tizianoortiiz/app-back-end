<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BabyMedia extends Model
{
    protected $table = 'baby_media';

    protected $fillable = ['uploaded_by', 'disk', 'path', 'original_name', 'mime_type', 'type', 'size', 'captured_at'];

    protected $hidden = ['disk', 'path'];

    protected function casts(): array
    {
        return ['captured_at' => 'datetime', 'size' => 'integer'];
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function albums(): BelongsToMany
    {
        return $this->belongsToMany(Album::class, 'album_media', 'media_id', 'album_id')->withTimestamps();
    }
}
