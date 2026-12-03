<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealLog extends Model
{
    protected $table = 'meal_logs';
    protected $guarded = [];

    public function items(): HasMany
    {
        return $this->hasMany(MealLogItem::class, 'meal_log_id');
    }
}
