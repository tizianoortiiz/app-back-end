<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Baby extends Model
{
    protected $fillable = ['name', 'birth_date', 'gender'];

    /** @var array<int, BabyMember|null> */
    private array $membershipCache = [];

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

    public function media(): HasMany
    {
        return $this->hasMany(BabyMedia::class);
    }

    public function membershipFor(User $user): ?BabyMember
    {
        if (! array_key_exists($user->id, $this->membershipCache)) {
            $this->membershipCache[$user->id] = $this->members()->where('user_id', $user->id)->first();
        }

        return $this->membershipCache[$user->id];
    }

    public function hasParent(User $user): bool
    {
        return $this->membershipFor($user)?->role === Role::Parent;
    }
}
