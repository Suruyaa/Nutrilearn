<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningQueue extends Model
{
    protected $table = 'learning_queue';
    protected $guarded = [];

    protected $casts = [
        'payload_json' => 'array',
        'processed_at' => 'datetime',
    ];
}
