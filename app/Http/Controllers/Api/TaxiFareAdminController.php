<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaxiFareSetting;
use App\Models\TaxiRideClass;
use App\Services\TaxiFare;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaxiFareAdminController extends Controller
{
    public function show()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->payload(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'base' => 'required|numeric|min:0|max:100000',
            'per_km' => 'required|numeric|min:0|max:100000',
            'minimum' => 'required|numeric|min:0|max:100000',
            'rides' => 'required|array|size:4',
            'rides.*.code' => 'required|string|in:moto,txopela,carro,conforto|distinct',
            'rides.*.name' => 'required|string|max:40',
            'rides.*.detail' => 'nullable|string|max:80',
            'rides.*.multiplier' => 'required|numeric|min:0.01|max:20',
            'rides.*.vehicle' => 'required|string|in:Moto,Carro',
        ]);

        DB::transaction(function () use ($data) {
            TaxiFareSetting::current()->update([
                'base' => $data['base'],
                'per_km' => $data['per_km'],
                'minimum' => $data['minimum'],
            ]);

            foreach (array_values($data['rides']) as $index => $ride) {
                TaxiRideClass::query()->updateOrCreate(
                    ['code' => $ride['code']],
                    [
                        'name' => $ride['name'],
                        'detail' => $ride['detail'] ?? '',
                        'multiplier' => $ride['multiplier'],
                        'vehicle' => $ride['vehicle'],
                        'sort_order' => $index + 1,
                    ]
                );
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Preços de viagem guardados.',
            'data' => $this->payload(),
        ]);
    }

    private function payload(): array
    {
        $settings = TaxiFareSetting::current();
        TaxiRideClass::ensureDefaults();

        return [
            'base' => (float) $settings->base,
            'per_km' => (float) $settings->per_km,
            'minimum' => (float) $settings->minimum,
            'rides' => TaxiFare::rides(),
        ];
    }
}
