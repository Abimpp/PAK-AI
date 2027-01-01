<?php

namespace App\Http\Controllers;

use App\Enums\AgentExecutionStatus;
use App\Enums\AiRecommendationType;
use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
use App\Enums\RecommendationStatus;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Services\Ai\SalesStrategyService;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Promotion\PromotionService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiStrategyController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public SalesStrategyService $strategyService,
        public PromotionService $promotionService,
        public HppCalculatorService $hppCalculator,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $strategy = $this->strategyService->build($restaurant);

        $pendingPromoCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        $recentLogs = AgentExecutionLog::forRestaurant($restaurant)
            ->whereIn('workflow_type', ['strategy', 'bundling'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('ai.strategy', [
            'restaurant' => $restaurant,
            'strategy' => $strategy,
            'pendingCount' => $pendingPromoCount,
            'maxSlots' => $maxSlots,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function saveTarget(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $validated = $request->validate([
            'target_amount' => ['required', 'numeric', 'min:100000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'target_amount.required' => 'Nominal target profit wajib diisi.',
            'target_amount.min' => 'Nominal target profit minimal Rp 100.000.',
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
        ]);

        $existing = ProfitTarget::forRestaurant($restaurant)->latest('end_date')->first();
        if ($existing) {
            $existing->update([
                'target_amount' => round((float) $validated['target_amount'], 2),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
            ]);
        } else {
            ProfitTarget::create([
                'restaurant_id' => $restaurant->id,
                'target_amount' => round((float) $validated['target_amount'], 2),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
            ]);
        }

        return redirect()
            ->route('ai.strategy')
            ->with('status', 'Target profit bulanan berhasil diperbarui menjadi '.Format::rupiah($validated['target_amount']).'.');
    }

    public function applyBundle(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:400'],
            'type' => ['required', Rule::in([PromotionType::Bundling->value, PromotionType::Decoy->value])],
            'promo_price' => ['required', 'numeric', 'min:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.item_role' => ['nullable', 'string'],
        ]);

        $promo = $this->promotionService->create($restaurant, $request->user(), [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? 'Strategi penjualan hasil persetujuan Owner di Asisten AI.',
            'type' => $validated['type'],
            'source' => PromotionSource::Ai,
            'promo_price' => $validated['promo_price'],
            'status' => PromotionStatus::Approved,
            'start_date' => now('Asia/Jakarta'),
            'end_date' => now('Asia/Jakarta')->addDays(30),
            'items' => $validated['items'],
        ]);

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'workflow_type' => 'strategy',
            'step_order' => 1,
            'tool_name' => 'approve_strategy_promotion',
            'input_payload' => ['type' => $validated['type'], 'promo_price' => (float) $validated['promo_price']],
            'output_summary' => ['promotion_id' => $promo->id, 'status' => 'approved'],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 12,
        ]);

        return redirect()
            ->route('ai.strategy')
            ->with('status', "Strategi promo \"{$promo->name}\" berhasil disetujui dan langsung aktif di Kasir (POS).");
    }

    public function applyPrice(Request $request, Product $product): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($product->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'new_price' => ['required', 'numeric', 'min:500'],
            'cost_snapshot' => ['nullable', 'numeric', 'min:0'],
            'recommendation_id' => ['nullable', 'uuid'],
        ]);

        // Stale-check HPP: pastikan biaya modal tidak berubah drastis (>5%) sejak rekomendasi disusun
        $liveHpp = $this->hppCalculator->calculateProduct($product)['hpp'];
        $snapshot = isset($validated['cost_snapshot']) ? (float) $validated['cost_snapshot'] : $liveHpp;
        if ($snapshot > 0 && (abs($liveHpp - $snapshot) / $snapshot) > 0.05) {
            return back()->withErrors([
                'price' => "HPP \"{$product->name}\" telah berubah sejak saran dibuat (dari ".Format::rupiah($snapshot).' menjadi '.Format::rupiah($liveHpp).'). Muat ulang halaman untuk Harga Saran terbaru.',
            ]);
        }

        $oldPrice = (float) $product->selling_price;
        $newPrice = round((float) $validated['new_price'], 2);
        $product->update(['selling_price' => $newPrice]);

        if (! empty($validated['recommendation_id'])) {
            AiRecommendation::forRestaurant($restaurant)
                ->whereKey($validated['recommendation_id'])
                ->where('type', AiRecommendationType::PriceAdjustment)
                ->update(['status' => RecommendationStatus::Approved]);
        }

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'workflow_type' => 'strategy',
            'step_order' => 1,
            'tool_name' => 'approve_suggested_price',
            'input_payload' => ['product' => $product->name, 'old_price' => $oldPrice, 'new_price' => $newPrice],
            'output_summary' => ['stale_check' => 'passed', 'live_hpp' => $liveHpp],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 9,
        ]);

        return redirect()
            ->route('ai.strategy')
            ->with('status', "Harga jual \"{$product->name}\" berhasil diperbarui dari ".Format::rupiah($oldPrice).' menjadi '.Format::rupiah($newPrice).'.');
    }
}
