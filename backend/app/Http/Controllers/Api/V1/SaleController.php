<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Requests\Api\V1\VoidSaleRequest;
use App\Http\Requests\PosCheckoutRequest;
use App\Http\Requests\SwitchSaleToCashRequest;
use App\Http\Resources\Api\V1\RestaurantResource;
use App\Http\Resources\Api\V1\SaleResource;
use App\Models\Sale;
use App\Services\Pos\PosCheckoutService;
use App\Services\Pos\PosPaymentService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleController extends ApiController
{
    public function __construct(
        public PosCheckoutService $posCheckout,
        public PosPaymentService $posPayment,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $filters = $this->parseFilters($request);
        $perPage = $this->resolvePerPage($request);

        $start = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $end = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        $sales = Sale::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereBetween('transaction_date', [$start, $end])
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('invoice_number', 'like', $term)
                        ->orWhereHas('details.product', fn (Builder $p) => $p->where('name', 'like', $term));
                });
            })
            ->with(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status'])
            ->latest('transaction_date')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($sales, SaleResource::class, 'Riwayat transaksi penjualan berhasil dimuat.', [
            'filters' => $filters,
        ]);
    }

    public function store(PosCheckoutRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $result = $this->posCheckout->checkout($restaurant, $request->user(), $request->validated());

        $sale = $result['sale']->load([
            'restaurant',
            'details.product:id,name',
            'details.promotion:id,name',
            'cashTransaction:id,sale_id,status',
        ]);

        $message = $sale->isPending()
            ? 'Tagihan QRIS berhasil dibuat. Stok bahan dan Buku Arus Kas akan tercatat otomatis setelah pembayaran lunas.'
            : 'Transaksi berhasil disimpan dan tercatat otomatis di Buku Arus Kas.';

        return $this->created(
            new SaleResource($sale),
            $message,
            [
                'stock_warnings' => $result['stock_warnings'],
                'restaurant' => (new RestaurantResource($restaurant))->resolve($request),
            ],
        );
    }

    public function show(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $sale->load([
            'restaurant',
            'details.product:id,name',
            'details.promotion:id,name',
            'cashTransaction:id,sale_id,status',
        ]);

        return $this->ok(new SaleResource($sale), 'Detail transaksi berhasil dimuat.', [
            'restaurant' => (new RestaurantResource($restaurant))->resolve($request),
        ]);
    }

    public function void(VoidSaleRequest $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $wasPending = $sale->isPending();
        $wasPaidQris = $sale->isPaid() && $sale->payment_method === PaymentMethod::Qris;

        $voided = $this->posCheckout->voidSale($sale, $request->validated('reason'));
        $voided->load([
            'restaurant',
            'details.product:id,name',
            'details.promotion:id,name',
            'cashTransaction:id,sale_id,status',
        ]);

        $message = match (true) {
            $wasPending => "Tagihan {$sale->invoice_number} dibatalkan. Stok bahan dan Buku Arus Kas tidak berubah.",
            $wasPaidQris => "Transaksi {$sale->invoice_number} di-void secara internal. Pengembalian dana QRIS ke pembeli dilakukan manual/tunai.",
            default => "Transaksi {$sale->invoice_number} berhasil dibatalkan (void).",
        };

        return $this->ok(new SaleResource($voided), $message);
    }

    public function paymentStatus(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $result = $this->posPayment->syncGatewayStatus($sale);
        $fresh = $result['sale']->load(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status']);

        return $this->ok(new SaleResource($fresh), 'Status pembayaran berhasil diperiksa.', [
            'stock_warnings' => $result['stock_warnings'],
        ]);
    }

    public function confirmPayment(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $result = $this->posPayment->confirmLocalQris($sale);
        $fresh = $result['sale']->load(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status']);

        return $this->ok(
            new SaleResource($fresh),
            $result['already_settled']
                ? 'Transaksi ini sudah lunas sebelumnya.'
                : 'Pembayaran QRIS dikonfirmasi lunas.',
            ['stock_warnings' => $result['stock_warnings']],
        );
    }

    public function simulatePayment(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $result = $this->posPayment->simulateSandboxPayment($sale);
        $fresh = $result['sale']->load(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status']);

        return $this->ok(
            new SaleResource($fresh),
            'Simulasi pembayaran Midtrans Sandbox berhasil.',
            ['stock_warnings' => $result['stock_warnings']],
        );
    }

    public function switchToCash(SwitchSaleToCashRequest $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $result = $this->posPayment->switchPendingToCash($sale, (float) $request->validated('paid_amount'));
        $fresh = $result['sale']->load(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status']);

        return $this->ok(
            new SaleResource($fresh),
            $result['switched_to_cash']
                ? 'Pembayaran dialihkan ke Tunai dan transaksi berhasil diselesaikan.'
                : 'QRIS sudah terbayar di Midtrans sehingga transaksi langsung ditandai lunas.',
            ['stock_warnings' => $result['stock_warnings']],
        );
    }

    public function cancel(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $reason = trim((string) $request->input('reason', '')) ?: 'Dibatalkan oleh kasir sebelum dibayar';
        $cancelled = $this->posPayment->cancelPending($sale, $reason)
            ->load(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status']);

        return $this->ok(
            new SaleResource($cancelled),
            "Tagihan {$cancelled->invoice_number} dibatalkan.",
        );
    }

    public function regenerateQris(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($sale, $restaurant);

        $updated = $this->posPayment->regenerateQris($sale)
            ->load(['restaurant', 'details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status']);

        return $this->ok(new SaleResource($updated), 'Kode QRIS baru berhasil dibuat.');
    }

    /**
     * @return array{q: string, status: string, start_date: string, end_date: string}
     */
    private function parseFilters(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', SaleStatus::Pending->value, SaleStatus::Paid->value, SaleStatus::Void->value], true)) {
            $status = 'all';
        }

        $startDate = $now->copy()->startOfMonth()->toDateString();
        $endDate = $now->copy()->endOfMonth()->toDateString();

        try {
            $rawStart = trim((string) $request->query('start_date', ''));
            $rawEnd = trim((string) $request->query('end_date', ''));
            if ($rawStart !== '') {
                $startDate = Carbon::parse($rawStart, 'Asia/Jakarta')->toDateString();
            }
            if ($rawEnd !== '') {
                $endDate = Carbon::parse($rawEnd, 'Asia/Jakarta')->toDateString();
            }
            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
        } catch (\Throwable) {
            // Fallback ke bulan aktif
        }

        return [
            'q' => $q,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }
}
