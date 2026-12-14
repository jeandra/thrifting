<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Product;
use App\Models\Category;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_model_accessors_and_scopes(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 1]);

        $this->assertTrue($product->is_one_of_one());
        $this->assertTrue($product->is_available());

        $product2 = Product::create(['title' => 'Batik Shirt', 'slug' => 'batik-shirt', 'brand' => 'Brand B', 'description' => 'Batik shirt alami', 'price' => 250000, 'quantity' => null]);
        $this->assertTrue($product2->is_one_of_one());
        $this->assertTrue($product2->is_available());

        $product3 = Product::create(['title' => 'Celana', 'slug' => 'celana', 'brand' => 'Brand C', 'description' => 'Celana kasual', 'price' => 189000, 'quantity' => 0]);
        $this->assertFalse($product3->is_one_of_one());
        $this->assertFalse($product3->is_available());

        $product4 = Product::create(['title' => 'Kaos', 'slug' => 'kaos', 'brand' => 'Brand D', 'description' => 'Kaos cotton', 'price' => 300000, 'quantity' => 5]);
        $product4->update(['is_published' => false]);
        $this->assertFalse($product4->is_available());

        $this->assertTrue(Product::available()->count() > 0);
    }

    public function test_category_model_accessor_and_scope(): void
    {
        $category = Category::create(['name' => 'Jaket', 'slug' => 'jaket', 'description' => 'Jaket berbagai model', 'is_published' => true]);

        $this->assertTrue($category->is_published_visible());
        $this->assertTrue(Category::available()->count() > 0);

        $category2 = Category::create(['name' => 'Baju', 'slug' => 'baju', 'description' => 'Baju casual', 'is_published' => false]);
        $this->assertFalse($category2->is_published_visible());
    }

    public function test_cart_service_add_valid(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);

        $lines = $service->getLines();
        $this->assertArrayHasKey($product->id, $lines);
        $this->assertSame(1, $lines[$product->id]['quantity']);
    }

    public function test_cart_service_add_one_of_one_twice(): void
    {
        $product = Product::create(['title' => 'Limited Print', 'slug' => 'limited-print', 'brand' => 'Brand A', 'description' => 'Print limited edition', 'price' => 469000, 'quantity' => null]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->add($product->id);

        $lines = $service->getLines();
        $this->assertArrayHasKey($product->id, $lines);
        $this->assertSame(1, $lines[$product->id]['quantity']);
    }

    public function test_cart_service_add_limited_quantity_decrement(): void
    {
        $product = Product::create(['title' => 'Batik Shirt', 'slug' => 'batik-shirt', 'brand' => 'Brand B', 'description' => 'Batik shirt alami', 'price' => 250000, 'quantity' => 3]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->add($product->id);

        $lines = $service->getLines();
        $this->assertSame(2, $lines[$product->id]['quantity']);
    }

    public function test_cart_service_add_invalid_product_ignored(): void
    {
        $service = new \App\Services\CartService([]);
        $service->add(999999);

        $lines = $service->getLines();
        $this->assertEmpty($lines);
    }

    public function test_cart_service_remove_valid(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->remove($product->id);

        $lines = $service->getLines();
        $this->assertEmpty($lines);
    }

    public function test_cart_service_remove_invalid_product_ignored(): void
    {
        $service = new \App\Services\CartService([]);
        $service->remove(999999);

        $lines = $service->getLines();
        $this->assertEmpty($lines);
    }

    public function test_cart_service_update_quantity_valid(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->updateQuantity($product->id, 3);

        $lines = $service->getLines();
        $this->assertSame(3, $lines[$product->id]['quantity']);
    }

    public function test_cart_service_update_quantity_one_of_one_capped_at_one(): void
    {
        $product = Product::create(['title' => 'Limited Print', 'slug' => 'limited-print', 'brand' => 'Brand A', 'description' => 'Print limited edition', 'price' => 469000, 'quantity' => null]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->updateQuantity($product->id, 5);

        $lines = $service->getLines();
        $this->assertSame(1, $lines[$product->id]['quantity']);
    }

    public function test_cart_service_update_quantity_exceeds_stock_capped(): void
    {
        $product = Product::create(['title' => 'Batik Shirt', 'slug' => 'batik-shirt', 'brand' => 'Brand B', 'description' => 'Batik shirt alami', 'price' => 250000, 'quantity' => 2]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->updateQuantity($product->id, 5);

        $lines = $service->getLines();
        $this->assertSame(2, $lines[$product->id]['quantity']);
    }

    public function test_cart_service_update_quantity_zero_removes_line(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->updateQuantity($product->id, 0);

        $lines = $service->getLines();
        $this->assertEmpty($lines);
    }

    public function test_cart_service_update_quantity_invalid_product_ignored(): void
    {
        $service = new \App\Services\CartService([]);
        $service->updateQuantity(999999, 3);

        $lines = $service->getLines();
        $this->assertEmpty($lines);
    }

    public function test_cart_service_get_lines(): void
    {
        $product1 = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);
        $product2 = Product::create(['title' => 'Batik Shirt', 'slug' => 'batik-shirt', 'brand' => 'Brand B', 'description' => 'Batik shirt alami', 'price' => 250000, 'quantity' => 3]);

        $service = new \App\Services\CartService([]);
        $service->add($product1->id);
        $service->add($product2->id);

        $lines = $service->getLines();

        $this->assertCount(2, $lines);
        $this->assertArrayHasKey($product1->id, $lines);
        $this->assertArrayHasKey($product2->id, $lines);
    }

    public function test_cart_service_calculate_subtotal(): void
    {
        $product1 = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);
        $product2 = Product::create(['title' => 'Batik Shirt', 'slug' => 'batik-shirt', 'brand' => 'Brand B', 'description' => 'Batik shirt alami', 'price' => 250000, 'quantity' => 3]);

        $service = new \App\Services\CartService([]);
        $service->add($product1->id);
        $service->add($product1->id);
        $service->add($product2->id);

        $subtotal = $service->calculateSubtotal();

        $this->assertSame(1188000, $subtotal);
    }

    public function test_cart_service_calculate_total(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);
        $service->add($product->id);

        $total = $service->calculateTotal();

        $this->assertSame(938000, $total);
    }

    public function test_cart_service_validate_stock_all_available(): void
    {
        $product = Product::create(['title' => 'Jaket Kulit', 'slug' => 'jaket-kulit', 'brand' => 'Brand A', 'description' => 'Jaket kulit premium', 'price' => 469000, 'quantity' => 5]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);

        $this->assertTrue($service->validateStock());
    }

    public function test_cart_service_validate_stock_sufficient(): void
    {
        $product = Product::create(['title' => 'Batik Shirt', 'slug' => 'batik-shirt', 'brand' => 'Brand B', 'description' => 'Batik shirt alami', 'price' => 469000, 'quantity' => 1]);

        $service = new \App\Services\CartService([]);
        $service->add($product->id);

        $this->assertTrue($service->validateStock());
    }

    public function test_cart_service_validate_stock_invalid_product(): void
    {
        $service = new \App\Services\CartService([]);
        $service->add(999999);

        $this->assertTrue($service->validateStock());
    }
}