<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxiRideClass extends Model
{
    protected $fillable = [
        'code',
        'name',
        'detail',
        'base',
        'per_km',
        'minimum',
        'vehicle',
        'sort_order',
    ];

    protected $casts = [
        'base' => 'float',
        'per_km' => 'float',
        'minimum' => 'float',
        'sort_order' => 'integer',
    ];

    public static function ensureDefaults(): void
    {
        if (static::query()->exists()) {
            return;
        }

        foreach ([
            ['code' => 'moto', 'name' => 'Moto', 'detail' => '1 pessoa', 'base' => 35.71, 'per_km' => 17.86, 'minimum' => 57.14, 'vehicle' => 'Moto', 'sort_order' => 1],
            ['code' => 'txopela', 'name' => 'Txopela', 'detail' => 'Até 3 pessoas', 'base' => 50, 'per_km' => 25, 'minimum' => 80, 'vehicle' => 'Moto', 'sort_order' => 2],
            ['code' => 'carro', 'name' => 'Carro', 'detail' => 'Até 4 pessoas', 'base' => 85.71, 'per_km' => 42.86, 'minimum' => 137.14, 'vehicle' => 'Carro', 'sort_order' => 3],
            ['code' => 'conforto', 'name' => 'Conforto', 'detail' => 'Ar condicionado', 'base' => 121.43, 'per_km' => 60.71, 'minimum' => 194.29, 'vehicle' => 'Carro', 'sort_order' => 4],
        ] as $row) {
            static::query()->create($row);
        }
    }
}
