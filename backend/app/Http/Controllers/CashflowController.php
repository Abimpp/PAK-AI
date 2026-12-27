<?php

namespace App\Http\Controllers;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Http\Requests\StoreCashTransactionRequest;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Services\Finance\CashflowService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashflowController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public CashflowService $cashflowService,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $filters = $this->parseFilters($request);

        $periodStart = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $periodEnd = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        // Ringkasan kas periode (seluruh transaksi posted pada rentang tanggal aktif)
        $periodTransactions = CashTransaction::forRestaurant($restaurant)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->get();

        $summary = CashflowService::summarize($periodTransactions, (float) $restaurant->opening_cash_balance);

        $postedIn = $periodTransactions->filter(
            fn (CashTransaction $tx): bool => $tx->status === CashTransactionStatus::Posted && $tx->type === CashTransactionType::In
        );
        $posInCount = $postedIn->filter(fn (CashTransaction $tx): bool => $tx->isFromPos())->count();
        $manualInCount = $postedIn->count() - $posInCount;

        $transactions = $this->buildFilteredQuery($restaurant->id, $filters)
            ->with(['sale:id,invoice_number', 'purchaseDetails.ingredient:id,name,unit'])
            ->latest('transaction_date')
            ->paginate(12)
            ->withQueryString();

        $ingredients = Ingredient::forRestaurant($restaurant)
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'current_price']);

        return view('cashflow.index', [
            'restaurant' => $restaurant,
            'transactions' => $transactions,
            'summary' => $summary,
            'posInCount' => $posInCount,
            'manualInCount' => $manualInCount,
            'filters' => $filters,
            'dateRangeLabel' => Format::dateShort($periodStart).' – '.Format::dateShort($periodEnd),
            'categories' => CashCategory::cases(),
            'ingredients' => $ingredients,
            'defaultDateTime' => now('Asia/Jakarta')->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(StoreCashTransactionRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $validated = $request->validated();

        $tx = $this->cashflowService->recordManual($restaurant, $request->user(), [
            'type' => $validated['type'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'transaction_date' => Carbon::parse($validated['transaction_date'], 'Asia/Jakarta'),
            'purchase_items' => $validated['purchase_items'] ?? [],
        ]);

        $purchasedCount = $tx->purchaseDetails->count();
        $extraNote = $purchasedCount > 0
            ? " Stok & riwayat harga {$purchasedCount} bahan baku ikut diperbarui."
            : '';

        return redirect()
            ->route('cashflow.index')
            ->with('status', "Catatan {$tx->type->label()} sebesar ".Format::rupiah($tx->amount).' berhasil disimpan.'.$extraNote);
    }

    public function void(Request $request, CashTransaction $cashTransaction): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        abort_unless($cashTransaction->restaurant_id === $restaurant->id, 403);

        $this->cashflowService->voidManual($cashTransaction);

        return redirect()
            ->route('cashflow.index', array_filter($request->only(['q', 'type', 'category', 'start_date', 'end_date'])))
            ->with('status', 'Catatan kas manual berhasil dibatalkan (void).');
    }

    public function export(Request $request): StreamedResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $filters = $this->parseFilters($request);

        $rows = $this->buildFilteredQuery($restaurant->id, $filters)
            ->with('sale:id,invoice_number')
            ->latest('transaction_date')
            ->get();

        $filename = 'buku-arus-kas-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tanggal & Jam (WIB)',
                'Tipe',
                'Kategori',
                'Keterangan',
                'Referensi Invoice',
                'Sumber',
                'Nominal (Rp)',
                'Status',
            ]);

            foreach ($rows as $tx) {
                $signedAmount = $tx->type === CashTransactionType::In
                    ? (int) round((float) $tx->amount)
                    : -((int) round((float) $tx->amount));

                fputcsv($out, [
                    Format::dateTimeShort($tx->transaction_date),
                    $tx->type->label(),
                    $tx->category->label(),
                    $tx->description ?? '',
                    $tx->sale?->invoice_number ?? '',
                    $tx->isFromPos() ? 'Kasir Otomatis' : 'Input Manual',
                    $signedAmount,
                    $tx->status->label(),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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

    /**
     * @param  array{q: string, type: string, category: string, start_date: string, end_date: string}  $filters
     */
    private function buildFilteredQuery(string $restaurantId, array $filters): Builder
    {
        $start = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $end = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        return CashTransaction::query()
            ->where('restaurant_id', $restaurantId)
            ->whereBetween('transaction_date', [$start, $end])
            ->when($filters['type'] !== 'all', fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['category'] !== 'all', fn (Builder $query) => $query->where('category', $filters['category']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('description', 'like', $term)
                        ->orWhereHas('sale', fn (Builder $s) => $s->where('invoice_number', 'like', $term));
                });
            });
    }
}
