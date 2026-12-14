<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxiRideClass extends Model
{
    protected $fillable = [
        'code',
        'name',
        'detail',
        'multiplier',
        'vehicle',
        'sort_order',
    ];

    protected $casts = [
        'multiplier' => 'float',
        'sort_order' => 'integer',
    ];

    public static function ensureDefaults(): void
    {
        if (static::query()->exists()) {
            return;
        }

        $now = now();
        foreach ([
            ['code' => 'moto', 'name' => 'Moto', 'detail' => '1 pessoa', 'multiplier' => round(5 / 7, 6), 'vehicle' => 'Moto', 'sort_order' => 1],
            ['code' => 'txopela', 'name' => 'Txopela', 'detail' => 'Até 3 pessoas', 'multiplier' => 1, 'vehicle' => 'Moto', 'sort_order' => 2],
            ['code' => 'carro', 'name' => 'Carro', 'detail' => 'Até 4 pessoas', 'multiplier' => round(12 / 7, 6), 'vehicle' => 'Carro', 'sort_order' => 3],
            ['code' => 'conforto', 'name' => 'Conforto', 'detail' => 'Ar condicionado', 'multiplier' => round(17 / 7, 6), 'vehicle' => 'Carro', 'sort_order' => 4],
        ] as $row) {
            static::query()->create([...$row, 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}
