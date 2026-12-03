<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifiedDishMemory extends Model
{
    protected $table = 'verified_dish_memory';
    protected $guarded = [];

    protected $casts = [
        'components_json' => 'array',
    ];
}
