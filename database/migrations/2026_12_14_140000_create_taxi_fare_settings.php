<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxi_fare_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('base', 10, 2);
            $table->decimal('per_km', 10, 2);
            $table->decimal('minimum', 10, 2);
            $table->timestamps();
        });

        Schema::create('taxi_ride_classes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 40);
            $table->string('detail', 80)->default('');
            $table->decimal('multiplier', 10, 6);
            $table->string('vehicle', 20);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('taxi_fare_settings')->insert([
            'base' => 50,
            'per_km' => 25,
            'minimum' => 80,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('taxi_ride_classes')->insert([
            ['code' => 'moto', 'name' => 'Moto', 'detail' => '1 pessoa', 'multiplier' => round(5 / 7, 6), 'vehicle' => 'Moto', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'txopela', 'name' => 'Txopela', 'detail' => 'Até 3 pessoas', 'multiplier' => 1, 'vehicle' => 'Moto', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'carro', 'name' => 'Carro', 'detail' => 'Até 4 pessoas', 'multiplier' => round(12 / 7, 6), 'vehicle' => 'Carro', 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'conforto', 'name' => 'Conforto', 'detail' => 'Ar condicionado', 'multiplier' => round(17 / 7, 6), 'vehicle' => 'Carro', 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('taxi_ride_classes');
        Schema::dropIfExists('taxi_fare_settings');
    }
};
