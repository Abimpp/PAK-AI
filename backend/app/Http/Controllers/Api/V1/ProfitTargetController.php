<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreProfitTargetRequest;
use App\Http\Resources\Api\V1\ProfitTargetResource;
use App\Models\ProfitTarget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfitTargetController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        $targets = ProfitTarget::forRestaurant($restaurant)
            ->orderByDesc('end_date')
            ->get();

        $active = $targets->first();

        return $this->ok([
            'active_target' => $active ? (new ProfitTargetResource($active))->resolve($request) : null,
            'history' => ProfitTargetResource::collection($targets)->resolve($request),
        ], 'Target profit berhasil dimuat.');
    }

    public function store(StoreProfitTargetRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $validated = $request->validated();

        $existing = ProfitTarget::forRestaurant($restaurant)->latest('end_date')->first();

        if ($existing) {
            $existing->update([
                'target_amount' => round((float) $validated['target_amount'], 2),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
            ]);

            return $this->ok(
                new ProfitTargetResource($existing->refresh()),
                'Target profit berhasil diperbarui.',
            );
        }

        $target = ProfitTarget::create([
            'restaurant_id' => $restaurant->id,
            'target_amount' => round((float) $validated['target_amount'], 2),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
        ]);

        return $this->created(
            new ProfitTargetResource($target),
            'Target profit berhasil disimpan.',
        );
    }
}
