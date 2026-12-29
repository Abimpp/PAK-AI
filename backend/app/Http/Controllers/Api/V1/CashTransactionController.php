<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Http\Requests\StoreCashTransactionRequest;
use App\Http\Resources\Api\V1\CashTransactionResource;
use App\Models\CashTransaction;
use App\Services\Finance\CashflowService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashTransactionController extends ApiController
{
    public function __construct(
        public CashflowService $cashflowService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $filters = $this->parseFilters($request);
        $perPage = $this->resolvePerPage($request);

        $periodStart = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $periodEnd = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        $periodTransactions = CashTransaction::forRestaurant($restaurant)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->get();

        $summary = CashflowService::summarize($periodTransactions, (float) $restaurant->opening_cash_balance);

        $postedIn = $periodTransactions->filter(
            fn (CashTransaction $tx): bool => $tx->status === CashTransactionStatus::Posted && $tx->type === CashTransactionType::In,
        );
        $posInCount = $postedIn->filter(fn (CashTransaction $tx): bool => $tx->isFromPos())->count();
        $manualInCount = $postedIn->count() - $posInCount;

        $transactions = CashTransaction::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->when($filters['type'] !== 'all', fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['category'] !== 'all', fn (Builder $query) => $query->where('category', $filters['category']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('description', 'like', $term)
                        ->orWhereHas('sale', fn (Builder $s) => $s->where('invoice_number', 'like', $term));
                });
            })
            ->with(['sale:id,invoice_number', 'purchaseDetails.ingredient:id,name,unit'])
            ->latest('transaction_date')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($transactions, CashTransactionResource::class, 'Buku arus kas berhasil dimuat.', [
            'summary' => $summary,
            'pos_in_count' => $posInCount,
            'manual_in_count' => $manualInCount,
            'filters' => $filters,
        ]);
    }

    public function store(StoreCashTransactionRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $validated = $request->validated();

        $tx = $this->cashflowService->recordManual($restaurant, $request->user(), [
            'type' => $validated['type'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'transaction_date' => Carbon::parse($validated['transaction_date'], 'Asia/Jakarta'),
            'purchase_items' => $validated['purchase_items'] ?? [],
        ]);

        return $this->created(
            new CashTransactionResource($tx->load(['sale:id,invoice_number', 'purchaseDetails.ingredient:id,name,unit'])),
            'Catatan arus kas manual berhasil disimpan.',
        );
    }

    public function void(Request $request, CashTransaction $cashTransaction): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($cashTransaction, $restaurant);

        $voided = $this->cashflowService->voidManual($cashTransaction);
        $voided->load(['sale:id,invoice_number', 'purchaseDetails.ingredient:id,name,unit']);

        return $this->ok(
            new CashTransactionResource($voided),
            'Catatan kas manual berhasil dibatalkan (void).',
        );
    }

    /**
     * @return array{q: string, type: string, category: string, start_date: string, end_date: string}
     */
    private function parseFilters(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');
        if (! in_array($type, ['all', CashTransactionType::In->value, CashTransactionType::Out->value], true)) {
            $type = 'all';
        }

        $category = (string) $request->query('category', 'all');
        if ($category !== 'all' && CashCategory::tryFrom($category) === null) {
            $category = 'all';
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
            'type' => $type,
            'category' => $category,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }
}
