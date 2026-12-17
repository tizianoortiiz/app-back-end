<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BabyMember extends Model
{
    protected $fillable = ['baby_id', 'user_id', 'role'];
}
