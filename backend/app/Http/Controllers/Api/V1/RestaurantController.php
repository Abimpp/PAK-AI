<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\UpdateRestaurantRequest;
use App\Http\Resources\Api\V1\RestaurantResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestaurantController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        return $this->ok(new RestaurantResource($restaurant), 'Profil restoran berhasil dimuat.');
    }

    public function update(UpdateRestaurantRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $data = $request->validated();

        $restaurant->update([
            'name' => trim($data['name']),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
            'opening_cash_balance' => round((float) $data['opening_cash_balance'], 2),
        ]);

        return $this->ok(
            new RestaurantResource($restaurant->refresh()),
            'Profil restoran dan saldo awal kas berhasil diperbarui.',
        );
    }
}
