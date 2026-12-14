<?php

namespace App\Support;

use InvalidArgumentException;

final readonly class Money
{
    public function __construct(public int $rupiah)
    {
        if ($rupiah < 0) {
            throw new InvalidArgumentException('Amount must not be negative.');
        }
    }

    public static function fromRupiah(int $rupiah): self
    {
        return new self($rupiah);
    }

    public function format(): string
    {
        return 'Rp '.number_format($this->rupiah, 0, ',', '.');
    }

    public function add(Money $other): self
    {
        return new self($this->rupiah + $other->rupiah);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->rupiah * $quantity);
    }

    public function equals(Money $other): bool
    {
        return $this->rupiah === $other->rupiah;
    }
}
