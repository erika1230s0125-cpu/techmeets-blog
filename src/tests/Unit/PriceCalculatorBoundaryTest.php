<?php

namespace Tests\Unit;

use App\Services\PriceCalculator;
use PHPUnit\Framework\TestCase;

class PriceCalculatorBoundaryTest extends TestCase
{
    private PriceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PriceCalculator();
    }

    // 0%（下限ちょうど）
    public function test_discount_at_lower_boundary(): void
    {
        $result = $this->calculator->applyDiscount(1000, 0);

        $this->assertSame(1000, $result);
    }

    // 100%（上限ちょうど）
    public function test_discount_at_upper_boundary(): void
    {
        $result = $this->calculator->applyDiscount(1000, 100);

        $this->assertSame(0, $result);
    }

    // -1%（下限の1つ外）
    public function test_discount_below_lower_boundary(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->calculator->applyDiscount(1000, -1);
    }

    // 101%（上限の1つ外）
    public function test_discount_above_upper_boundary(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->calculator->applyDiscount(1000, 101);
    }
}
