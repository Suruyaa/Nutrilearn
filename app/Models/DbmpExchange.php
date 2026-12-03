<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DbmpExchange extends Model
{
    protected $table = 'dbmp_exchanges';
    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'tinggi_natrium' => 'boolean',
        'tinggi_kalium' => 'boolean',
        'tinggi_purin' => 'boolean',
        'tinggi_kolesterol' => 'boolean',
    ];
}
