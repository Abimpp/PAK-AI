<?php

namespace Tests\Unit;

use App\Services\CuanJujur\BusinessCalculator as B;
use App\Services\CuanJujur\MarginCalculator as M;
use PHPUnit\Framework\TestCase;

class BusinessCalculatorTest extends TestCase
{
    public function test_arus_kas_dan_margin_kas(): void
    {
        $txs = [
            ['type' => 'in', 'category' => 'penjualan', 'amount' => 9_700_000],
            ['type' => 'in', 'category' => 'modal', 'amount' => 1_000_000],
            ['type' => 'out', 'category' => 'belanja_bahan', 'amount' => 4_800_000],
            ['type' => 'out', 'category' => 'operasional', 'amount' => 1_750_000],
            ['type' => 'out', 'category' => 'cicilan', 'amount' => 500_000],
        ];

        $res = B::cashSummary($txs, 2_000_000);

        $this->assertSame(10_700_000.0, $res['total_in']);
        $this->assertSame(7_050_000.0, $res['total_out']);
        $this->assertSame(3_650_000.0, $res['net_cash_flow']);
        $this->assertSame(5_650_000.0, $res['ending_balance']);
        $this->assertSame(4_900_000.0, $res['gross_cash_profit']);
        $this->assertEqualsWithDelta(0.5052, $res['gross_cash_margin'], 0.001);
        $this->assertEqualsWithDelta(0.3247, $res['net_cash_margin'], 0.001);
    }

    public function test_hpp_per_porsi_susut_markup_dan_titik_impas(): void
    {
        $beras = 3 * B::effectiveUnitPrice(13000, 0.03);
        $ayam = 1 * B::effectiveUnitPrice(34000, 0.15);
        $telur = 10 * 2200;
        $minyak = 0.8 * 20000;
        $totalBatch = $beras + $ayam + $telur + $minyak + 40000 + 25000;
        $hppPerPorsi = round($totalBatch / 20);

        $this->assertEquals(9160, $hppPerPorsi);
        $this->assertEqualsWithDelta(0.4911, M::margin(18000, 9160, 0.0), 0.001);
        $this->assertEqualsWithDelta(0.9651, B::markup(18000, 9160), 0.001);
        $this->assertSame(18500, M::minPrice(9160, 0.0, 0.50));
        $this->assertSame(198, B::breakEvenPortions(1_750_000, 18000, 9160));
    }

    public function test_simulasi_pemilihan_bahan_baku(): void
    {
        $slots = [
            [
                'name' => 'Beras',
                'weight' => 1.5,
                'options' => [
                    ['label' => 'Medium', 'qty' => 0.15, 'unit_price' => 13000, 'waste_rate' => 0.03, 'quality' => 7],
                    ['label' => 'Premium', 'qty' => 0.15, 'unit_price' => 16000, 'waste_rate' => 0.02, 'quality' => 9],
                ],
            ],
            [
                'name' => 'Ayam',
                'weight' => 1.2,
                'options' => [
                    ['label' => 'Paha', 'qty' => 0.12, 'unit_price' => 34000, 'waste_rate' => 0.15, 'quality' => 9],
                    ['label' => 'Dada', 'qty' => 0.12, 'unit_price' => 38000, 'waste_rate' => 0.10, 'quality' => 8],
                ],
            ],
        ];

        $rows = B::simulateIngredients($slots, 0.5, 0.5, 8000, 7.5);

        $this->assertCount(4, $rows);
        $this->assertContains('Rekomendasi Terbaik', $rows[0]['labels']);
        $this->assertContains('Opsi Terakhir', $rows[3]['labels']);
        $this->assertTrue($rows[0]['compliant']);
    }

    public function test_bundle_dan_promo(): void
    {
        $b = B::calculateBundle(15000, 8200, 5000, 1200, 0.30, 0.10, 20);

        $this->assertTrue($b['safe']);
        $this->assertSame(20000, $b['normal_price']);
        $this->assertSame(9400.0, $b['bundle_hpp']);
        $this->assertSame(13500, $b['min_price']);
        $this->assertEqualsWithDelta(0.325, $b['max_discount'], 0.001);
        $this->assertEqualsWithDelta(0.10, $b['applied_discount'], 0.001);
        $this->assertSame(18000, $b['bundle_price']);
        $this->assertEqualsWithDelta(0.4778, $b['bundle_margin'], 0.001);
        $this->assertSame(172000.0, $b['profit_potential']);
    }

    public function test_void_kas_diabaikan_dan_support_lift_bundle_otomatis(): void
    {
        $cash = B::cashSummary([
            ['type' => 'in', 'category' => 'penjualan', 'amount' => 100000, 'status' => 'posted'],
            ['type' => 'in', 'category' => 'penjualan', 'amount' => 50000, 'status' => 'void'],
        ]);
        $this->assertSame(100000.0, $cash['sales']);

        $menusById = [
            1 => ['menu_id' => 1, 'name' => 'Nasi Goreng', 'price' => 15000, 'cost' => 8200.0],
            2 => ['menu_id' => 2, 'name' => 'Es Teh', 'price' => 5000, 'cost' => 1200.0],
        ];
        // 4 nota: 2 nota berisi keduanya, 1 nota hanya A, 1 nota hanya B
        $details = [
            ['sale_id' => 1, 'menu_id' => 1], ['sale_id' => 1, 'menu_id' => 2],
            ['sale_id' => 2, 'menu_id' => 1], ['sale_id' => 2, 'menu_id' => 2],
            ['sale_id' => 3, 'menu_id' => 1],
            ['sale_id' => 4, 'menu_id' => 2],
        ];
        $recs = B::bundleRecommendationsFromSales($details, $menusById, 0.30, 0.10);

        $this->assertCount(1, $recs);
        $this->assertEqualsWithDelta(0.5, $recs[0]['support'], 0.001);
        // P(A)=3/4, P(B)=3/4 -> Lift = 0.5 / (0.75 * 0.75) = 0.89
        $this->assertEqualsWithDelta(0.89, $recs[0]['lift'], 0.01);
        $this->assertSame(18000, $recs[0]['bundle_price']);
    }
}
