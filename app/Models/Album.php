<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Album extends Model
{
    protected $fillable = ['baby_id', 'created_by', 'title', 'type'];

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(BabyMedia::class);
    }
}
