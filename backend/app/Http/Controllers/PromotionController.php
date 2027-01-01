<?php

namespace App\Http\Controllers;

use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
use App\Http\Requests\StorePromotionRequest;
use App\Models\AiRecommendation;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\Promotion\PromotionService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public PromotionService $promotionService,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $statusFilter = (string) $request->query('status', 'all');
        $sourceFilter = (string) $request->query('source', 'all');

        $allPromotions = Promotion::forRestaurant($restaurant)
            ->with('details.product:id,name,selling_price')
            ->latest('created_at')
            ->get();

        $counts = [
            'active' => 0,
            'scheduled' => 0,
            'ended' => 0,
        ];

        $decorated = $allPromotions->map(function (Promotion $promo) use (&$counts): array {
            $state = $promo->displayState();
            $stateKey = match ($state) {
                'Aktif' => 'active',
                'Terjadwal' => 'scheduled',
                default => 'ended',
            };
            $counts[$stateKey]++;

            $normalPrice = (float) $promo->details->sum(
                fn ($d): float => (float) ($d->product?->selling_price ?? 0) * $d->quantity
            );
            $promoPrice = (float) $promo->promo_price;
            $savings = max(0.0, round($normalPrice - $promoPrice, 2));

            $dateRange = 'Tanpa batas waktu';
            if ($promo->start_date && $promo->end_date) {
                $dateRange = Format::dateShort($promo->start_date).' – '.Format::dateShort($promo->end_date);
            } elseif ($promo->start_date) {
                $dateRange = 'Mulai '.Format::dateShort($promo->start_date);
            } elseif ($promo->end_date) {
                $dateRange = 'Sampai '.Format::dateShort($promo->end_date);
            }

            return [
                'id' => $promo->id,
                'name' => $promo->name,
                'description' => $promo->description,
                'type' => $promo->type->value,
                'type_label' => $promo->type->label(),
                'source' => $promo->source->value,
                'is_ai' => $promo->source === PromotionSource::Ai,
                'is_enabled' => $promo->status === PromotionStatus::Approved,
                'state_key' => $stateKey,
                'state_label' => $state,
                'normal_price' => round($normalPrice, 2),
                'promo_price' => $promoPrice,
                'savings' => $savings,
                'date_range' => $dateRange,
                'start_date' => $promo->start_date?->timezone('Asia/Jakarta')->toDateString(),
                'end_date' => $promo->end_date?->timezone('Asia/Jakarta')->toDateString(),
                'items' => $promo->details->map(fn ($d): array => [
                    'product_id' => $d->product_id,
                    'name' => $d->product?->name ?? 'Produk',
                    'quantity' => $d->quantity,
                    'item_role' => $d->item_role->value,
                ])->values()->all(),
                'toggle_url' => route('promotions.toggle', $promo),
                'update_url' => route('promotions.update', $promo),
                'destroy_url' => route('promotions.destroy', $promo),
            ];
        });

        $filtered = $decorated->filter(function (array $row) use ($statusFilter, $sourceFilter): bool {
            if ($statusFilter !== 'all' && $row['state_key'] !== $statusFilter) {
                return false;
            }
            if ($sourceFilter !== 'all' && $row['source'] !== $sourceFilter) {
                return false;
            }

            return true;
        })->values()->all();

        $payloads = $decorated->keyBy('id')->all();

        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'selling_price'])
            ->map(fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'selling_price' => (float) $p->selling_price,
            ])
            ->values()
            ->all();

        $pendingAiCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        return view('promotions.index', [
            'restaurant' => $restaurant,
            'promotions' => $filtered,
            'promoPayloads' => $payloads,
            'counts' => $counts,
            'products' => $products,
            'types' => PromotionType::cases(),
            'statusFilter' => $statusFilter,
            'sourceFilter' => $sourceFilter,
            'pendingAiCount' => $pendingAiCount,
            'maxSlots' => $maxSlots,
        ]);
    }

    public function store(StorePromotionRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $data = $request->validated();

        $promo = $this->promotionService->create($restaurant, $request->user(), [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'source' => PromotionSource::Manual,
            'promo_price' => $data['promo_price'],
            'status' => PromotionStatus::Approved,
            'start_date' => ! empty($data['start_date']) ? $data['start_date'].' 00:00:00' : null,
            'end_date' => ! empty($data['end_date']) ? $data['end_date'].' 23:59:59' : null,
            'items' => $data['items'],
        ]);

        return redirect()
            ->route('promotions.index')
            ->with('status', "Promo \"{$promo->name}\" berhasil dibuat dan langsung tersedia di Kasir (POS).");
    }

    public function update(StorePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($promotion->restaurant_id === $restaurant->id, 403);

        $data = $request->validated();

        $this->promotionService->update($promotion, [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'promo_price' => $data['promo_price'],
            'start_date' => ! empty($data['start_date']) ? $data['start_date'].' 00:00:00' : null,
            'end_date' => ! empty($data['end_date']) ? $data['end_date'].' 23:59:59' : null,
            'items' => $data['items'],
        ]);

        return redirect()
            ->route('promotions.index')
            ->with('status', "Promo \"{$promotion->name}\" berhasil diperbarui.");
    }

    public function toggle(Request $request, Promotion $promotion): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($promotion->restaurant_id === $restaurant->id, 403);

        $updated = $this->promotionService->toggleStatus($promotion);
        $label = $updated->status === PromotionStatus::Approved ? 'diaktifkan' : 'diakhiri';

        return redirect()
            ->route('promotions.index', array_filter($request->only(['status', 'source'])))
            ->with('status', "Promo \"{$updated->name}\" berhasil {$label}.");
    }

    public function destroy(Request $request, Promotion $promotion): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($promotion->restaurant_id === $restaurant->id, 403);

        $name = $promotion->name;
        $promotion->delete();

        return redirect()
            ->route('promotions.index')
            ->with('status', "Promo \"{$name}\" berhasil dihapus.");
    }
}
