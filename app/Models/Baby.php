<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Baby extends Model
{
    protected $fillable = ['name', 'birth_date', 'photo_path', 'created_by'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function members(): HasMany
    {
        return $this->hasMany(BabyMember::class);
    }

    public function albums(): HasMany
    {
        return $this->hasMany(Album::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(BabyInvitation::class);
    }
}
