<?php

namespace Tests\Unit;

use App\Services\Catalog\HppCalculatorService;
use App\Services\Catalog\InventoryService;
use App\Services\Finance\CashflowService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HppAndCashflowCalculatorTest extends TestCase
{
    public function test_rumus_hpp_batch_margin_markup_harga_saran_titik_impas_dan_ojol(): void
    {
        $beras = 3 * HppCalculatorService::effectiveUnitPrice(13000, 0.03);
        $ayam = 1 * HppCalculatorService::effectiveUnitPrice(34000, 0.15);
        $telur = 10 * 2200;
        $minyak = 0.8 * 20000;
        $totalBatch = $beras + $ayam + $telur + $minyak + 40000 + 25000;
        $hppPerPorsi = round($totalBatch / 20);

        $this->assertEquals(9160, $hppPerPorsi);
        $this->assertEqualsWithDelta(0.4911, HppCalculatorService::margin(18000, $hppPerPorsi), 0.001);
        $this->assertEqualsWithDelta(0.9651, HppCalculatorService::markup(18000, $hppPerPorsi), 0.001);
        $this->assertSame(18500, HppCalculatorService::suggestedPrice($hppPerPorsi, 0.50));
        $this->assertSame(198, HppCalculatorService::breakEvenPortions(1750000, 18000, $hppPerPorsi));
        $this->assertSame(22100, HppCalculatorService::onlineDeliveryPrice(15000, 0.20, 0.15));
    }

    public function test_rumus_arus_kas_margin_kas_dan_pengabaian_void(): void
    {
        $txs = [
            ['type' => 'in', 'category' => 'penjualan', 'amount' => 9700000, 'status' => 'posted'],
            ['type' => 'in', 'category' => 'modal', 'amount' => 1000000, 'status' => 'posted'],
            ['type' => 'in', 'category' => 'penjualan', 'amount' => 500000, 'status' => 'void'],
            ['type' => 'out', 'category' => 'belanja_bahan', 'amount' => 4800000, 'status' => 'posted'],
            ['type' => 'out', 'category' => 'operasional', 'amount' => 1750000, 'status' => 'posted'],
            ['type' => 'out', 'category' => 'cicilan', 'amount' => 500000, 'status' => 'posted'],
        ];

        $res = CashflowService::summarize($txs, 2000000);

        $this->assertSame(10700000.0, $res['total_in']);
        $this->assertSame(7050000.0, $res['total_out']);
        $this->assertSame(3650000.0, $res['net_cash_flow']);
        $this->assertSame(5650000.0, $res['ending_balance']);
        $this->assertSame(4900000.0, $res['gross_cash_profit']);
        $this->assertEqualsWithDelta(0.5052, $res['gross_cash_margin'], 0.001);
        $this->assertEqualsWithDelta(0.3247, $res['net_cash_margin'], 0.001);
    }

    public function test_konversi_satuan_pintar_ke_satuan_dasar(): void
    {
        $kgToGram = InventoryService::convertToBaseUnit(2.5, 'kg', 'gram');
        $this->assertSame(2500.0, $kgToGram['quantity']);
        $this->assertSame(62.0, InventoryService::convertUnitPriceToBase(62000, 'kg', 'gram'));

        $literToMl = InventoryService::convertToBaseUnit(5, 'liter', 'ml');
        $this->assertSame(5000.0, $literToMl['quantity']);
        $this->assertSame(29.0, InventoryService::convertUnitPriceToBase(29000, 'liter', 'ml'));

        $this->expectException(InvalidArgumentException::class);
        InventoryService::convertToBaseUnit(1, 'kg', 'ml');
    }
}
