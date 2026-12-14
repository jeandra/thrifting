<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_rupiah_with_dot_thousands_separator(): void
    {
        $this->assertSame('Rp 469.000', Money::fromRupiah(469000)->format());
        $this->assertSame('Rp 0', Money::fromRupiah(0)->format());
    }

    public function test_adds_and_multiplies_integer_rupiah(): void
    {
        $a = Money::fromRupiah(150000);
        $b = Money::fromRupiah(50000);

        $this->assertSame(200000, $a->add($b)->rupiah);
        $this->assertSame(450000, $a->multiply(3)->rupiah);
        $this->assertTrue($a->equals(Money::fromRupiah(150000)));
    }

    public function test_rejects_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromRupiah(-1);
    }
}
