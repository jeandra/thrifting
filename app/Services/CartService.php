<?php

namespace App\Services;

use App\Models\Product;

class CartService
{
    protected $cart;

    public function __construct(array $cart = [])
    {
        $this->cart = $cart;
    }

    public function add(int $productId, int $quantity = 1): self
    {
        $product = Product::find($productId);

        if (! $product || ! $product->is_available()) {
            return $this;
        }

        if ($product->is_one_of_one()) {
            $existing = $this->cart['cart'] ?? [];
            if (isset($existing[$productId])) {
                return $this;
            }
        }

        $cart = $this->cart['cart'] ?? [];
        $cart[$productId] = ($cart[$productId] ?? 0) + $quantity;

        if ($product->quantity !== null && $cart[$productId] > $product->quantity) {
            $cart[$productId] = $product->quantity;
        }

        $this->cart['cart'] = $cart;

        return $this;
    }

    public function remove(int $productId): self
    {
        $product = Product::find($productId);

        if (! $product) {
            return $this;
        }

        $cart = $this->cart['cart'] ?? [];
        unset($cart[$productId]);
        $this->cart['cart'] = $cart;

        return $this;
    }

    public function updateQuantity(int $productId, int $newQuantity): self
    {
        $product = Product::find($productId);

        if (! $product || ! $product->is_available()) {
            return $this;
        }

        $cart = $this->cart['cart'] ?? [];

        if ($newQuantity <= 0) {
            unset($cart[$productId]);
        } elseif ($product->is_one_of_one() && $newQuantity > 1) {
            $cart[$productId] = 1;
        } elseif ($product->quantity !== null && $newQuantity > $product->quantity) {
            $cart[$productId] = $product->quantity;
        } else {
            $cart[$productId] = $newQuantity;
        }

        $this->cart['cart'] = $cart;

        return $this;
    }

    public function getLines(): array
    {
        $cart = $this->cart['cart'] ?? [];
        $lines = [];

        foreach ($cart as $productId => $quantity) {
            $product = Product::find($productId);

            if (! $product) {
                continue;
            }

            $lines[$productId] = [
                'product' => $product,
                'quantity' => $quantity,
                'stock_status' => $product->is_available() ? 'available' : 'unavailable',
            ];
        }

        return $lines;
    }

    public function calculateSubtotal(): int
    {
        $total = 0;

        foreach ($this->getLines() as $line) {
            $total += $line['product']->price * $line['quantity'];
        }

        return $total;
    }

    public function calculateTotal(): int
    {
        return $this->calculateSubtotal();
    }

    public function validateStock(): bool
    {
        $cart = $this->cart['cart'] ?? [];

        foreach ($cart as $productId => $quantity) {
            $product = Product::find($productId);

            if (! $product || ! $product->is_available()) {
                return false;
            }

            if ($product->is_one_of_one()) {
                if ($quantity > 1) {
                    return false;
                }
            } elseif ($product->quantity !== null && $quantity > $product->quantity) {
                return false;
            }
        }

        return true;
    }
}