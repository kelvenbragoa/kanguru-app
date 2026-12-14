<?php

namespace App\Services;

use App\Models\TaxiFareSetting;
use App\Models\TaxiRideClass;

class TaxiFare
{
    public static function quote(float $originLat, float $originLng, float $destinationLat, float $destinationLng): array
    {
        $settings = TaxiFareSetting::current();
        $km = self::distanceKm($originLat, $originLng, $destinationLat, $destinationLng);
        $amount = max((float) $settings->minimum, round((float) $settings->base + ((float) $settings->per_km * $km), 2));

        return [
            'distance_km' => round($km, 2),
            'amount' => $amount,
            'currency' => 'MZN',
            'base' => (float) $settings->base,
            'per_km' => (float) $settings->per_km,
            'minimum' => (float) $settings->minimum,
            'options' => self::options($amount),
        ];
    }

    /**
     * Classes saved in the admin screen. Txopela multiplier 1 is the distance fare.
     *
     * @return list<array{code: string, name: string, detail: string, multiplier: float, vehicle: string}>
     */
    public static function rides(): array
    {
        TaxiRideClass::ensureDefaults();

        return TaxiRideClass::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (TaxiRideClass $ride) => [
                'code' => $ride->code,
                'name' => $ride->name,
                'detail' => (string) $ride->detail,
                'multiplier' => (float) $ride->multiplier,
                'vehicle' => $ride->vehicle,
            ])
            ->all();
    }

    public static function find(string $code): ?array
    {
        foreach (self::rides() as $ride) {
            if ($ride['code'] === $code) {
                return $ride;
            }
        }

        return null;
    }

    public static function options(float $baseAmount): array
    {
        return array_map(function (array $ride) use ($baseAmount) {
            return [
                'code' => $ride['code'],
                'name' => $ride['name'],
                'detail' => $ride['detail'],
                'vehicle' => $ride['vehicle'],
                'amount' => round($baseAmount * $ride['multiplier'], 2),
            ];
        }, self::rides());
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
