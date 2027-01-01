<?php

namespace App\View\Composers;

use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\Sale;
use App\Services\Catalog\InventoryService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AppShellComposer
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public InventoryService $inventoryService,
    ) {}

    public function compose(View $view): void
    {
        $user = Auth::user();
        $restaurant = $this->restaurantContext->resolve($user);

        $pendingAiCount = 0;
        $notifications = [];

        if ($restaurant) {
            $pendingAiCount = AiRecommendation::forRestaurant($restaurant)
                ->pendingPromoQueue()
                ->count();

            $pendingSalesCount = Sale::forRestaurant($restaurant)
                ->where('status', SaleStatus::Pending)
                ->count();

            if ($pendingSalesCount > 0) {
                $notifications[] = [
                    'tone' => 'warning',
                    'title' => "{$pendingSalesCount} Tagihan QRIS menunggu pembayaran",
                    'detail' => 'Lanjutkan, konfirmasi lunas, atau batalkan di Riwayat Transaksi.',
                    'href' => route('transactions.index', ['status' => SaleStatus::Pending->value]),
                ];
            }

            if ($pendingAiCount > 0) {
                $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
                $notifications[] = [
                    'tone' => 'ai',
                    'title' => "{$pendingAiCount}/{$maxSlots} Rekomendasi AI menunggu persetujuan",
                    'detail' => 'Tinjau usulan promo bundling sebelum diaktifkan ke Kasir.',
                    'href' => route('ai.bundling'),
                ];
            }

            $alerts = $this->inventoryService->getAlerts($restaurant);

            foreach (array_slice($alerts['low_stock'], 0, 2) as $item) {
                $notifications[] = [
                    'tone' => $item['is_critical'] ? 'danger' : 'warning',
                    'title' => ($item['is_critical'] ? 'Stok Kritis: ' : 'Stok Menipis: ').$item['name'],
                    'detail' => 'Tersisa '.Format::quantity($item['stock'], $item['unit']).' (Min '.Format::quantity($item['minimum_stock'], $item['unit']).').',
                    'href' => route('ingredients.index'),
                ];
            }

            foreach (array_slice($alerts['price_spikes'], 0, 2) as $spike) {
                $notifications[] = [
                    'tone' => 'danger',
                    'title' => 'Harga Naik: '.$spike['name'],
                    'detail' => 'Naik +'.Format::percent($spike['change_ratio'], 0).' dari periode sebelumnya.',
                    'href' => route('ingredients.index'),
                ];
            }
        }

        $view->with([
            'shellUser' => $user,
            'shellRestaurant' => $restaurant,
            'shellPendingAiCount' => $pendingAiCount,
            'shellNotifications' => $notifications,
        ]);
    }
}
