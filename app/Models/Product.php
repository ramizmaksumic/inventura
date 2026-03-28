<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'team_id',
        'name',

        'unit_type',
        'package_volume',
        'dose_size',
        'doses_per_package',

        'purchase_price',
        'sell_price',
        'category'
    ];

    public function team()
    {
        return $this->belongsTo(Team::class);
    }
}
