<?php

namespace App\Models;

use App\Enums\AlbumType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Album extends Model
{
    protected $fillable = ['created_by', 'owner_id', 'type', 'system_key', 'title', 'description'];

    protected function casts(): array
    {
        return ['type' => AlbumType::class];
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(BabyMedia::class, 'album_media', 'album_id', 'media_id')->withTimestamps();
    }

    /** Álbumes que un miembro no padre/madre puede ver: todos menos los personales ajenos. */
    public function scopeVisibleToRelative(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('type', '!=', AlbumType::Personal->value)
            ->orWhere('owner_id', $user->id));
    }
}
