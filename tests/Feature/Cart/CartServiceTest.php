<?php

namespace Tests\Feature\Cart;

use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    private function cart(): CartService
    {
        return app(CartService::class);
    }

    public function test_add_update_remove_and_subtotal_use_server_prices(): void
    {
        $product = Product::factory()->limited(3)->create(['price' => 125000]);

        $this->cart()->add($product, 2);
        $this->assertSame(2, $this->cart()->count());
        $this->assertSame(250000, $this->cart()->subtotal());

        $this->cart()->update($product, 3);
        $this->assertSame(375000, $this->cart()->subtotal());

        $this->cart()->remove($product->id);
        $this->assertSame(0, $this->cart()->count());
    }

    public function test_one_of_one_cannot_be_added_twice_or_updated_beyond_stock(): void
    {
        $product = Product::factory()->oneOfOne()->create();
        $this->cart()->add($product, 1);

        try {
            $this->cart()->add($product, 1);
            $this->fail('Expected ProductUnavailableException');
        } catch (ProductUnavailableException $e) {
            $this->assertSame('Stok tidak mencukupi.', $e->getMessage());
        }

        $this->expectException(ProductUnavailableException::class);
        $this->cart()->update($product, 2);
    }

    public function test_rejects_unpublished_sold_out_and_invalid_quantity(): void
    {
        foreach ([Product::factory()->unpublished()->create(), Product::factory()->soldOut()->create()] as $product) {
            try {
                $this->cart()->add($product);
                $this->fail('Expected ProductUnavailableException');
            } catch (ProductUnavailableException $e) {
                $this->assertSame('Produk tidak tersedia.', $e->getMessage());
            }
        }

        $product = Product::factory()->create();
        $this->expectException(\InvalidArgumentException::class);
        $this->cart()->update($product, 0);
    }

    public function test_stale_lines_are_flagged_and_excluded_from_subtotal(): void
    {
        $available = Product::factory()->create(['price' => 100000]);
        $soldLater = Product::factory()->limited(2)->create(['price' => 50000]);
        $unpublishedLater = Product::factory()->create(['price' => 70000]);

        $this->cart()->add($available);
        $this->cart()->add($soldLater, 2);
        $this->cart()->add($unpublishedLater);

        $soldLater->update(['quantity' => 1]);
        $unpublishedLater->update(['is_published' => false]);

        $lines = $this->cart()->lines()->keyBy('productId');
        $this->assertTrue($lines[$available->id]->isAvailable());
        $this->assertSame('insufficient_stock', $lines[$soldLater->id]->issue);
        $this->assertSame('unavailable', $lines[$unpublishedLater->id]->issue);
        $this->assertTrue($this->cart()->hasIssues());
        $this->assertSame(100000, $this->cart()->subtotal());
    }
}
