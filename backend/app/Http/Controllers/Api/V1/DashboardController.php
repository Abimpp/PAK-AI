<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Finance\DashboardAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    public function __construct(
        public DashboardAnalyticsService $dashboardAnalytics,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        [$periodKey, $start, $end] = $this->resolvePeriod($request);

        $analytics = $this->dashboardAnalytics->build($restaurant, $start, $end);

        return $this->ok($analytics, 'Ringkasan dashboard berhasil dimuat.', [
            'period_key' => $periodKey,
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon}
     */
    private function resolvePeriod(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $period = (string) $request->query('period', 'month');

        if ($period === 'today') {
            return ['today', $now->copy()->startOfDay(), $now->copy()->endOfDay()];
        }

        if ($period === '7d') {
            return ['7d', $now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()];
        }

        if ($period === 'custom') {
            $rawStart = (string) $request->query('start_date', '');
            $rawEnd = (string) $request->query('end_date', '');

            try {
                if ($rawStart !== '' && $rawEnd !== '') {
                    $start = Carbon::parse($rawStart, 'Asia/Jakarta')->startOfDay();
                    $end = Carbon::parse($rawEnd, 'Asia/Jakarta')->endOfDay();

                    if ($start->gt($end)) {
                        [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                    }

                    return ['custom', $start, $end];
                }
            } catch (\Throwable) {
                // Fallback ke bulan berjalan bila format tanggal tidak valid
            }
        }

        return ['month', $now->copy()->startOfMonth(), $now->copy()->endOfMonth()];
    }
}
