<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Services\Pos\PosCheckoutService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public PosCheckoutService $posCheckout,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $filters = $this->parseFilters($request);

        $salesQuery = $this->buildFilteredQuery($restaurant->id, $filters);

        $sales = $salesQuery
            ->with(['details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status'])
            ->latest('transaction_date')
            ->paginate(12)
            ->withQueryString();

        $salesPayloads = $sales->getCollection()->mapWithKeys(
            fn (Sale $sale): array => [$sale->id => $this->serializeSale($sale, $restaurant)]
        )->all();

        $initialSaleId = (string) $request->query('sale', '');
        if ($initialSaleId !== '' && ! isset($salesPayloads[$initialSaleId])) {
            $directSale = Sale::forRestaurant($restaurant)
                ->with(['details.product:id,name', 'details.promotion:id,name', 'cashTransaction:id,sale_id,status'])
                ->find($initialSaleId);

            if ($directSale) {
                $salesPayloads[$directSale->id] = $this->serializeSale($directSale, $restaurant);
            } else {
                $initialSaleId = '';
            }
        }

        return view('transactions.index', [
            'restaurant' => $restaurant,
            'sales' => $sales,
            'salesPayloads' => $salesPayloads,
            'filters' => $filters,
            'initialSaleId' => $initialSaleId,
            'dateRangeLabel' => $this->formatRangeLabel($filters['start_date'], $filters['end_date']),
        ]);
    }

    public function void(Request $request, Sale $sale): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $this->posCheckout->voidSale($sale, $validated['reason'] ?? null);

        return redirect()
            ->route('transactions.index', array_filter([
                'q' => $request->input('q'),
                'status' => $request->input('status'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
                'sale' => $sale->id,
            ]))
            ->with('status', "Transaksi {$sale->invoice_number} berhasil dibatalkan (void). Buku kas dan stok bahan telah diperbarui.");
    }

    public function export(Request $request): StreamedResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $filters = $this->parseFilters($request);

        $sales = $this->buildFilteredQuery($restaurant->id, $filters)
            ->with(['details.product:id,name'])
            ->latest('transaction_date')
            ->get();

        $filename = 'riwayat-penjualan-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($sales): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM agar Excel langsung membaca karakter Rupiah & Bahasa Indonesia dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'No. Invoice',
                'Tanggal & Jam (WIB)',
                'Produk Dibeli',
                'Metode Bayar',
                'Subtotal (Rp)',
                'Diskon (Rp)',
                'Grand Total (Rp)',
                'Jumlah Bayar (Rp)',
                'Kembalian (Rp)',
                'Status',
                'Catatan',
            ]);

            foreach ($sales as $sale) {
                fputcsv($out, [
                    $sale->invoice_number,
                    Format::dateTimeShort($sale->transaction_date),
                    $this->summarizeProducts($sale->details, full: true),
                    $sale->payment_method->label(),
                    (int) round((float) $sale->total),
                    (int) round((float) $sale->discount),
                    (int) round((float) $sale->grand_total),
                    (int) round((float) $sale->paid_amount),
                    (int) round((float) $sale->change_amount),
                    $sale->status->label(),
                    $sale->note ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{q: string, status: string, start_date: string, end_date: string}
     */
    private function parseFilters(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', SaleStatus::Paid->value, SaleStatus::Void->value], true)) {
            $status = 'all';
        }

        $rawStart = trim((string) $request->query('start_date', ''));
        $rawEnd = trim((string) $request->query('end_date', ''));

        $startDate = $now->copy()->startOfMonth()->toDateString();
        $endDate = $now->copy()->endOfMonth()->toDateString();

        try {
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
            // Fallback ke bulan aktif bila input tanggal tidak valid
        }

        return [
            'q' => $q,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    /**
     * @param  array{q: string, status: string, start_date: string, end_date: string}  $filters
     */
    private function buildFilteredQuery(string $restaurantId, array $filters): Builder
    {
        $start = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $end = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        return Sale::query()
            ->where('restaurant_id', $restaurantId)
            ->whereBetween('transaction_date', [$start, $end])
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('invoice_number', 'like', $term)
                        ->orWhereHas('details.product', fn (Builder $p) => $p->where('name', 'like', $term));
                });
            });
    }

    private function formatRangeLabel(string $startDate, string $endDate): string
    {
        $start = Carbon::parse($startDate, 'Asia/Jakarta');
        $end = Carbon::parse($endDate, 'Asia/Jakarta');

        return Format::dateShort($start).' – '.Format::dateShort($end);
    }

    private function summarizeProducts(Collection $details, bool $full = false): string
    {
        $parts = $details->map(fn ($d): string => ($d->product?->name ?? 'Menu')." ({$d->quantity})")->values();

        if ($full || $parts->count() <= 2) {
            return $parts->implode(', ');
        }

        $extra = $parts->count() - 2;

        return $parts->take(2)->implode(', ').", +{$extra} lainnya";
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSale(Sale $sale, object $restaurant): array
    {
        $isPaid = $sale->status === SaleStatus::Paid;

        return [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'status' => $sale->status->value,
            'status_label' => $sale->status->label(),
            'transaction_date' => Format::dateTimeShort($sale->transaction_date).' WIB',
            'payment_method_label' => $sale->payment_method->label(),
            'cash_sync_label' => $isPaid ? 'Otomatis (Kas Masuk)' : 'Dibatalkan (Void)',
            'total' => (float) $sale->total,
            'discount' => (float) $sale->discount,
            'grand_total' => (float) $sale->grand_total,
            'paid_amount' => (float) $sale->paid_amount,
            'change_amount' => (float) $sale->change_amount,
            'note' => $sale->note,
            'void_url' => route('transactions.void', $sale),
            'cashflow_url' => route('cashflow.index', ['q' => $sale->invoice_number]),
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'items' => $sale->details->map(fn ($detail): array => [
                'name' => $detail->product?->name ?? 'Menu',
                'quantity' => $detail->quantity,
                'unit_price' => (float) $detail->unit_price,
                'subtotal' => (float) $detail->subtotal,
                'promotion_name' => $detail->promotion?->name,
            ])->values()->all(),
        ];
    }
}
