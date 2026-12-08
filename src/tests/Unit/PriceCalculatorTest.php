<?php

namespace Tests\Unit;

use App\Services\PriceCalculator;
use PHPUnit\Framework\TestCase;

class PriceCalculatorTest extends TestCase
{
    private PriceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PriceCalculator();
    }

    // 正常系：100円を2個、税率10%
    public function test_calculate_total_with_tax(): void
    {
        $result = $this->calculator->calculateTotal(100, 2, 0.1);

        $this->assertSame(220, $result);
    }

    // 正常系：1000円の20%引き
    public function test_apply_discount(): void
    {
        $result = $this->calculator->applyDiscount(1000, 20);

        $this->assertSame(800, $result);
    }

    // 異常系：価格がマイナスなら例外
    public function test_calculate_total_throws_exception_for_negative_price(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->calculator->calculateTotal(-100, 2);
    }
}
