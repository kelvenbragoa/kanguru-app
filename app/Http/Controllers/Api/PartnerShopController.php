<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\MediaPath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PartnerShopController extends Controller
{
    private const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public function show(Request $request)
    {
        $shop = $this->shop($request);

        return response()->json([
            'status' => 'success',
            'data' => $this->payload($shop),
        ]);
    }

    public function update(Request $request)
    {
        $shop = $this->shop($request);

        $validator = Validator::make($request->all(), [
            'is_paused' => 'sometimes|boolean',
            'is_open' => 'sometimes|boolean',
            'opening_hours' => 'sometimes|array',
            'opening_hours.*.closed' => 'nullable|boolean',
            'opening_hours.*.open' => 'nullable|date_format:H:i',
            'opening_hours.*.close' => 'nullable|date_format:H:i',
            'delivery_zone' => 'sometimes|array',
            'delivery_zone.label' => 'nullable|string|max:120',
            'delivery_zone.radius_km' => 'nullable|numeric|min:0|max:100',
            'delivery_zone.notes' => 'nullable|string|max:500',
            'photos' => 'sometimes|array|max:8',
            'photos.*' => 'string|max:500',
            'payout_method' => 'sometimes|nullable|in:mpesa,emola,bank',
            'payout_account' => 'sometimes|nullable|string|max:80',
            'payout_account_name' => 'sometimes|nullable|string|max:120',
            'contract_reference' => 'sometimes|nullable|string|max:80',
            'accept_contract' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [];

        if ($request->exists('is_paused')) {
            $data['is_paused'] = $request->boolean('is_paused');
        } elseif ($request->exists('is_open')) {
            $data['is_paused'] = ! $request->boolean('is_open');
        }

        if ($request->exists('opening_hours')) {
            $data['opening_hours'] = $this->hours($request->input('opening_hours', []));
        }

        if ($request->exists('delivery_zone')) {
            $zone = $request->input('delivery_zone', []);
            $data['delivery_zone'] = [
                'label' => $zone['label'] ?? null,
                'radius_km' => isset($zone['radius_km']) ? round((float) $zone['radius_km'], 1) : null,
                'notes' => $zone['notes'] ?? null,
            ];
        }

        if ($request->exists('photos')) {
            $photos = array_values(array_map(
                fn ($path) => MediaPath::normalize($path),
                $request->input('photos', [])
            ));
            $data['photos'] = $photos;
            if ($photos !== [] && ! $shop->image_url) {
                $data['image_url'] = $photos[0];
            }
        }

        foreach (['payout_method', 'payout_account', 'payout_account_name', 'contract_reference'] as $field) {
            if ($request->exists($field)) {
                $value = $request->input($field);
                $data[$field] = $value === '' ? null : $value;
            }
        }

        if ($request->boolean('accept_contract')) {
            $data['contract_accepted_at'] = now();
        }

        $shop->update($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Loja actualizada',
            'data' => $this->payload($shop->fresh()),
        ]);
    }

    public function storePhoto(Request $request)
    {
        $shop = $this->shop($request);
        $photos = $shop->photos ?? [];

        if (count($photos) >= 8) {
            return response()->json([
                'status' => 'error',
                'message' => 'A loja já tem 8 fotografias',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|image|max:4096',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $stored = $request->file('file')->store('uploads', 'public');
        $path = MediaPath::normalize('storage/'.$stored);
        $photos[] = $path;

        $shop->update([
            'photos' => $photos,
            'image_url' => $shop->image_url ?: $path,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Fotografia adicionada',
            'data' => $this->payload($shop->fresh()),
        ], 201);
    }

    public function destroyPhoto(Request $request)
    {
        $shop = $this->shop($request);
        $path = MediaPath::normalize((string) $request->input('path', ''));
        $photos = array_values(array_filter(
            $shop->photos ?? [],
            fn ($photo) => $photo !== $path
        ));

        $shop->update(['photos' => $photos]);

        return response()->json([
            'status' => 'success',
            'message' => 'Fotografia removida',
            'data' => $this->payload($shop->fresh()),
        ]);
    }

    private function shop(Request $request): Shop
    {
        $query = Shop::query()->where('owner_user_id', $request->user()->id);
        if ($request->filled('shop_id')) {
            $query->where('id', $request->integer('shop_id'));
        }

        $shop = $query->orderBy('name')->first();
        abort_unless($shop, 403, 'Sem loja associada');

        return $shop;
    }

    private function hours(array $input): array
    {
        $hours = [];
        foreach (self::DAYS as $day) {
            if (! isset($input[$day]) || ! is_array($input[$day])) {
                continue;
            }
            $hours[$day] = [
                'closed' => (bool) ($input[$day]['closed'] ?? false),
                'open' => $input[$day]['open'] ?? null,
                'close' => $input[$day]['close'] ?? null,
            ];
        }

        return $hours;
    }

    private function payload(Shop $shop): array
    {
        $hours = $shop->opening_hours ?: [];

        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'address' => $shop->address,
            'phone' => $shop->phone,
            'email' => $shop->email,
            'city' => $shop->city,
            'is_paused' => (bool) $shop->is_paused,
            'is_open' => ! $shop->is_paused,
            'opening_hours' => $hours === [] ? new \stdClass : $hours,
            'delivery_zone' => $shop->delivery_zone,
            'image_url' => $shop->image_url,
            'photos' => $shop->photos ?? [],
            'payout' => [
                'method' => $shop->payout_method,
                'account' => $shop->payout_account,
                'account_name' => $shop->payout_account_name,
            ],
            'contract' => [
                'reference' => $shop->contract_reference,
                'accepted_at' => $shop->contract_accepted_at?->toIso8601String(),
            ],
            'commission_rate' => (float) ($shop->commission_rate ?? config('kanguro.partner_commission_rate')),
        ];
    }
}
