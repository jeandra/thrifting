<?php

namespace App\Data;

use App\Models\Product;

final readonly class CartLine
{
    public function __construct(
        public int $productId,
        public ?Product $product,
        public int $quantity,
        public ?string $issue = null,
    ) {}

    public function isAvailable(): bool
    {
        return $this->issue === null;
    }

    public function unitPrice(): int
    {
        return $this->product === null ? 0 : $this->product->price;
    }

    public function lineTotal(): int
    {
        return $this->isAvailable() ? $this->unitPrice() * $this->quantity : 0;
    }

    public function productName(): string
    {
        return $this->product === null ? 'Produk tidak tersedia' : $this->product->name;
    }
}
