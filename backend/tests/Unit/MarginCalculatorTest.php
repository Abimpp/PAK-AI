<?php
namespace Tests\Unit;

use App\Services\CuanJujur\MarginCalculator as M;
use PHPUnit\Framework\TestCase;

class MarginCalculatorTest extends TestCase
{
    public function test_margin_dan_harga_minimum(): void
    {
        $this->assertEqualsWithDelta(0.30, M::margin(20000, 10000, 0.2), 0.0001);
        $this->assertSame(20000, M::minPrice(10000, 0.2, 0.3));
        $this->assertNull(M::minPrice(10000, 0.5, 0.5));
    }
}
