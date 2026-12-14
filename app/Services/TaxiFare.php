<?php

namespace App\Services;

use App\Models\TaxiRideClass;

class TaxiFare
{
    public static function quote(float $originLat, float $originLng, float $destinationLat, float $destinationLng): array
    {
        $km = self::distanceKm($originLat, $originLng, $destinationLat, $destinationLng);
        $options = self::options($km);
        $txopela = collect($options)->firstWhere('code', 'txopela') ?? ($options[0] ?? null);

        return [
            'distance_km' => round($km, 2),
            'amount' => (float) ($txopela['amount'] ?? 0),
            'currency' => 'MZN',
            'base' => (float) ($txopela['base'] ?? 0),
            'per_km' => (float) ($txopela['per_km'] ?? 0),
            'minimum' => (float) ($txopela['minimum'] ?? 0),
            'options' => $options,
        ];
    }

    /**
     * Each class has its own base, price per kilometre and minimum.
     *
     * @return list<array{code: string, name: string, detail: string, base: float, per_km: float, minimum: float, vehicle: string}>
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
                'base' => (float) $ride->base,
                'per_km' => (float) $ride->per_km,
                'minimum' => (float) $ride->minimum,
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

    public static function options(float $km): array
    {
        return array_map(function (array $ride) use ($km) {
            $amount = max(
                (float) $ride['minimum'],
                round((float) $ride['base'] + ((float) $ride['per_km'] * $km), 2)
            );

            return [
                'code' => $ride['code'],
                'name' => $ride['name'],
                'detail' => $ride['detail'],
                'vehicle' => $ride['vehicle'],
                'base' => (float) $ride['base'],
                'per_km' => (float) $ride['per_km'],
                'minimum' => (float) $ride['minimum'],
                'amount' => $amount,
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
