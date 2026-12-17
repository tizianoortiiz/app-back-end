<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BabyMember extends Model
{
    protected $fillable = ['user_id', 'role', 'joined_at'];

    protected function casts(): array
    {
        return ['role' => Role::class, 'joined_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }
}
