<?php

namespace Tests\Feature\Catalog;

use App\Enums\ProductCondition;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_published_purchasable_one_of_one_product(): void
    {
        $product = Product::factory()->create(['price' => 469000, 'condition' => ProductCondition::Good]);

        $this->assertTrue($product->isPurchasable());
        $this->assertFalse($product->isSoldOut());
        $this->assertSame(1, $product->availableQuantity());
        $this->assertSame('Rp 469.000', $product->priceMoney()->format());
        $this->assertSame(ProductCondition::Good, $product->condition);
    }

    public function test_published_scope_excludes_drafts_and_future_products(): void
    {
        $visible = Product::factory()->create();
        Product::factory()->unpublished()->create();
        Product::factory()->create(['is_published' => true, 'published_at' => now()->addDay()]);

        $this->assertSame([$visible->id], Product::published()->pluck('id')->all());
    }

    public function test_sold_out_and_unpublished_products_are_not_purchasable(): void
    {
        $this->assertFalse(Product::factory()->soldOut()->create()->isPurchasable());
        $this->assertFalse(Product::factory()->unpublished()->create()->isPurchasable());
        $this->assertTrue(Product::factory()->limited(3)->create()->isPurchasable());
    }

    public function test_measurements_are_cast_to_array_and_categories_attachable(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['measurements' => ['chest_cm' => 56, 'length_cm' => 70]]);
        $product->categories()->attach($category);

        $this->assertSame(56, $product->fresh()->measurements['chest_cm']);
        $this->assertTrue($product->categories->contains($category));
    }

    public function test_available_scope_excludes_sold_out_products(): void
    {
        $available = Product::factory()->create();
        Product::factory()->soldOut()->create();

        $this->assertSame([$available->id], Product::available()->pluck('id')->all());
    }

    public function test_collections_attach_and_published_scope_filters_drafts(): void
    {
        $collection = Collection::factory()->create();
        $draft = Collection::factory()->create(['is_published' => false]);
        $product = Product::factory()->create();
        $product->collections()->attach($collection);

        $this->assertTrue($product->collections->contains($collection));
        $this->assertSame([$collection->id], Collection::published()->pluck('id')->all());
        $this->assertNotContains($draft->id, Collection::published()->pluck('id')->all());
    }

    public function test_primary_image_prefers_flagged_image(): void
    {
        $product = Product::factory()->create();
        $product->images()->createMany([
            ['path' => 'products/a.jpg', 'alt_text' => 'first', 'sort_order' => 0],
            ['path' => 'products/b.jpg', 'alt_text' => 'primary', 'sort_order' => 1, 'is_primary' => true],
        ]);

        $this->assertSame('products/b.jpg', $product->primaryImage()->path);
    }
}
