<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
            'rides' => 'required|array|size:4',
            'rides.*.code' => 'required|string|in:moto,txopela,carro,conforto|distinct',
            'rides.*.name' => 'required|string|max:40',
            'rides.*.detail' => 'nullable|string|max:80',
            'rides.*.base' => 'required|numeric|min:0|max:100000',
            'rides.*.per_km' => 'required|numeric|min:0|max:100000',
            'rides.*.minimum' => 'required|numeric|min:0|max:100000',
            'rides.*.vehicle' => 'required|string|in:Moto,Carro',
        ]);

        DB::transaction(function () use ($data) {
            foreach (array_values($data['rides']) as $index => $ride) {
                TaxiRideClass::query()->updateOrCreate(
                    ['code' => $ride['code']],
                    [
                        'name' => $ride['name'],
                        'detail' => $ride['detail'] ?? '',
                        'base' => $ride['base'],
                        'per_km' => $ride['per_km'],
                        'minimum' => $ride['minimum'],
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
        return [
            'rides' => TaxiFare::rides(),
        ];
    }
}
