<?php

namespace App\Services\Promotion;

use App\Enums\PromotionItemRole;
use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    /**
     * @param  array{
     *     name: string,
     *     description?: string|null,
     *     type: PromotionType|string,
     *     source?: PromotionSource|string,
     *     promo_price: float|int,
     *     status?: PromotionStatus|string,
     *     recommendation_id?: string|null,
     *     start_date?: mixed,
     *     end_date?: mixed,
     *     items: array<int, array{product_id: string, quantity: int, item_role?: PromotionItemRole|string}>
     * }  $payload
     */
    public function create(Restaurant $restaurant, User $user, array $payload): Promotion
    {
        $items = $payload['items'] ?? [];
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal 1 produk wajib dimasukkan dalam promo.',
            ]);
        }

        $this->assertDateRangeValid($payload['start_date'] ?? null, $payload['end_date'] ?? null);

        return DB::transaction(function () use ($restaurant, $user, $payload, $items): Promotion {
            $promotion = Promotion::create([
                'restaurant_id' => $restaurant->id,
                'recommendation_id' => $payload['recommendation_id'] ?? null,
                'approved_by' => $user->id,
                'name' => trim($payload['name']),
                'description' => trim((string) ($payload['description'] ?? '')) ?: null,
                'type' => $payload['type'] instanceof PromotionType ? $payload['type'] : PromotionType::from((string) $payload['type']),
                'source' => isset($payload['source'])
                    ? ($payload['source'] instanceof PromotionSource ? $payload['source'] : PromotionSource::from((string) $payload['source']))
                    : PromotionSource::Manual,
                'promo_price' => round((float) $payload['promo_price'], 2),
                'status' => isset($payload['status'])
                    ? ($payload['status'] instanceof PromotionStatus ? $payload['status'] : PromotionStatus::from((string) $payload['status']))
                    : PromotionStatus::Approved,
                'start_date' => $payload['start_date'] ?? null,
                'end_date' => $payload['end_date'] ?? null,
            ]);

            $this->syncDetails($restaurant, $promotion, $items);

            return $promotion->load('details.product');
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Promotion $promotion, array $payload): Promotion
    {
        $this->assertDateRangeValid($payload['start_date'] ?? $promotion->start_date, $payload['end_date'] ?? $promotion->end_date);

        return DB::transaction(function () use ($promotion, $payload): Promotion {
            $promotion->update([
                'name' => isset($payload['name']) ? trim((string) $payload['name']) : $promotion->name,
                'description' => array_key_exists('description', $payload)
                    ? (trim((string) ($payload['description'] ?? '')) ?: null)
                    : $promotion->description,
                'type' => isset($payload['type'])
                    ? ($payload['type'] instanceof PromotionType ? $payload['type'] : PromotionType::from((string) $payload['type']))
                    : $promotion->type,
                'promo_price' => isset($payload['promo_price']) ? round((float) $payload['promo_price'], 2) : $promotion->promo_price,
                'start_date' => array_key_exists('start_date', $payload) ? $payload['start_date'] : $promotion->start_date,
                'end_date' => array_key_exists('end_date', $payload) ? $payload['end_date'] : $promotion->end_date,
            ]);

            if (isset($payload['items']) && is_array($payload['items'])) {
                $this->syncDetails($promotion->restaurant, $promotion, $payload['items']);
            }

            return $promotion->refresh()->load('details.product');
        });
    }

    public function toggleStatus(Promotion $promotion): Promotion
    {
        $nextStatus = $promotion->status === PromotionStatus::Approved
            ? PromotionStatus::Ended
            : PromotionStatus::Approved;

        $promotion->update(['status' => $nextStatus]);

        return $promotion->refresh();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function activeForPos(Restaurant $restaurant): Collection
    {
        return Promotion::forRestaurant($restaurant)
            ->activeNow()
            ->with('details.product')
            ->orderBy('name')
            ->get()
            ->map(function (Promotion $promo): array {
                $normalPrice = (float) $promo->details->sum(
                    fn (PromotionDetail $d): float => (float) ($d->product?->selling_price ?? 0) * $d->quantity
                );

                return [
                    'id' => $promo->id,
                    'name' => $promo->name,
                    'description' => $promo->description,
                    'type' => $promo->type->value,
                    'source' => $promo->source->value,
                    'normal_price' => round($normalPrice, 2),
                    'promo_price' => (float) $promo->promo_price,
                    'savings' => max(0.0, round($normalPrice - (float) $promo->promo_price, 2)),
                    'items' => $promo->details->map(fn (PromotionDetail $d): array => [
                        'product_id' => $d->product_id,
                        'name' => $d->product?->name ?? '-',
                        'quantity' => $d->quantity,
                        'item_role' => $d->item_role->value,
                    ])->values()->all(),
                ];
            });
    }

    /**
     * @param  array<int, array{product_id: string, quantity: int, item_role?: PromotionItemRole|string}>  $items
     */
    private function syncDetails(Restaurant $restaurant, Promotion $promotion, array $items): void
    {
        $productIds = array_values(array_unique(array_column($items, 'product_id')));
        $validProductIds = Product::forRestaurant($restaurant)
            ->whereIn('id', $productIds)
            ->pluck('id')
            ->all();

        if (count($validProductIds) !== count($productIds)) {
            throw ValidationException::withMessages([
                'items' => 'Terdapat produk yang tidak valid atau bukan milik restoran ini.',
            ]);
        }

        $promotion->details()->delete();

        $merged = [];
        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $role = isset($item['item_role'])
                ? ($item['item_role'] instanceof PromotionItemRole ? $item['item_role'] : PromotionItemRole::from((string) $item['item_role']))
                : PromotionItemRole::Item;

            $key = $item['product_id'].'|'.$role->value;
            if (! isset($merged[$key])) {
                $merged[$key] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'item_role' => $role,
                ];
            } else {
                $merged[$key]['quantity'] += $qty;
            }
        }

        foreach ($merged as $row) {
            PromotionDetail::create([
                'promotion_id' => $promotion->id,
                'product_id' => $row['product_id'],
                'quantity' => $row['quantity'],
                'item_role' => $row['item_role'],
            ]);
        }
    }

    private function assertDateRangeValid(mixed $startDate, mixed $endDate): void
    {
        if ($startDate && $endDate && now()->parse($endDate)->lt(now()->parse($startDate))) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal berakhir promo tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }
    }
}
