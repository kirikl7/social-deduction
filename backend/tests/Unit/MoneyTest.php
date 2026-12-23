<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_exact_cents_and_large_values(): void
    {
        $this->assertSame(101, Money::cents('1.01'));
        $this->assertSame('9999999999.99', Money::decimal(Money::cents('9999999999.99')));
    }
    public function test_negative_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::cents('-1');
    }
}
