<?php

namespace App\Services\Cart;

use App\Data\CartLine;
use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /**
     * @return array<int, int> produk id => kuantitas
     */
    public function raw(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $lines = [];

        foreach ($raw as $productId => $quantity) {
            $lines[(int) $productId] = (int) $quantity;
        }

        return $lines;
    }

    public function add(Product $product, int $quantity = 1): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Kuantitas minimal 1.');
        }

        if (! $product->isPurchasable()) {
            throw new ProductUnavailableException('Produk tidak tersedia.');
        }

        $raw = $this->raw();
        $total = ($raw[$product->id] ?? 0) + $quantity;

        if ($total > $product->availableQuantity()) {
            throw new ProductUnavailableException('Stok tidak mencukupi.');
        }

        $raw[$product->id] = $total;

        $this->session->put(self::SESSION_KEY, $raw);
    }

    public function update(Product $product, int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Kuantitas minimal 1.');
        }

        if (! $product->isPurchasable()) {
            throw new ProductUnavailableException('Produk tidak tersedia.');
        }

        if ($quantity > $product->availableQuantity()) {
            throw new ProductUnavailableException('Stok tidak mencukupi.');
        }

        $raw = $this->raw();
        $raw[$product->id] = $quantity;

        $this->session->put(self::SESSION_KEY, $raw);
    }

    public function remove(int $productId): void
    {
        $raw = $this->raw();
        unset($raw[$productId]);

        $this->session->put(self::SESSION_KEY, $raw);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /**
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();

        if ($raw === []) {
            return collect();
        }

        $products = Product::query()
            ->published()
            ->with('images')
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        return collect($raw)
            ->map(function (int $quantity, int $productId) use ($products): CartLine {
                $product = $products->get($productId);

                $issue = match (true) {
                    $product === null => 'unavailable',
                    $product->availableQuantity() <= 0 => 'sold_out',
                    $quantity > $product->availableQuantity() => 'insufficient_stock',
                    default => null,
                };

                return new CartLine($productId, $product, $quantity, $issue);
            })
            ->values();
    }

    public function subtotal(): int
    {
        return $this->lines()
            ->filter(fn (CartLine $line): bool => $line->isAvailable())
            ->sum(fn (CartLine $line): int => $line->lineTotal());
    }

    public function hasIssues(): bool
    {
        return $this->lines()->contains(fn (CartLine $line): bool => ! $line->isAvailable());
    }
}
