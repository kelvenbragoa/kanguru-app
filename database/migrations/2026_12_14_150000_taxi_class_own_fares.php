<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taxi_ride_classes', function (Blueprint $table) {
            $table->decimal('base', 10, 2)->default(50)->after('detail');
            $table->decimal('per_km', 10, 2)->default(25)->after('base');
            $table->decimal('minimum', 10, 2)->default(80)->after('per_km');
        });

        $setting = DB::table('taxi_fare_settings')->orderBy('id')->first();
        $base = (float) ($setting->base ?? 50);
        $perKm = (float) ($setting->per_km ?? 25);
        $minimum = (float) ($setting->minimum ?? 80);

        foreach (DB::table('taxi_ride_classes')->orderBy('id')->get() as $ride) {
            $factor = (float) ($ride->multiplier ?? 1);
            if ($factor <= 0) {
                $factor = 1;
            }
            DB::table('taxi_ride_classes')->where('id', $ride->id)->update([
                'base' => round($base * $factor, 2),
                'per_km' => round($perKm * $factor, 2),
                'minimum' => round($minimum * $factor, 2),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('taxi_ride_classes', function (Blueprint $table) {
            $table->dropColumn(['base', 'per_km', 'minimum']);
        });
    }
};
