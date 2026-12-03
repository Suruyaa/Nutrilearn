<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealLogItem extends Model
{
    protected $table = 'meal_log_items';
    protected $guarded = [];

    protected $casts = [
        'micronutrients_json' => 'array',
    ];

    public function mealLog(): BelongsTo
    {
        return $this->belongsTo(MealLog::class, 'meal_log_id');
    }
}
