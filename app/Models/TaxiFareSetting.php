<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxiFareSetting extends Model
{
    protected $fillable = [
        'base',
        'per_km',
        'minimum',
    ];

    protected $casts = [
        'base' => 'float',
        'per_km' => 'float',
        'minimum' => 'float',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'base' => 50,
            'per_km' => 25,
            'minimum' => 80,
        ]);
    }
}
