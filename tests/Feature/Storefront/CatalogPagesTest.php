<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_featured_collections_and_available_published_products(): void
    {
        Collection::factory()->create(['name' => 'Drop Klasik', 'is_published' => true, 'is_featured' => true]);
        Collection::factory()->create(['name' => 'Draft Drop', 'is_published' => false, 'is_featured' => true]);
        Product::factory()->create(['name' => 'Jaket Visible']);
        Product::factory()->unpublished()->create(['name' => 'Jaket Hidden']);
        Product::factory()->soldOut()->create(['name' => 'Jaket SoldOut']);

        $this->get('/')->assertOk()
            ->assertSee('Drop Klasik')
            ->assertDontSee('Draft Drop')
            ->assertSee('Jaket Visible')
            ->assertDontSee('Jaket Hidden')
            ->assertDontSee('Jaket SoldOut');
    }

    public function test_unpublished_collection_and_missing_category_return_404(): void
    {
        Collection::factory()->create(['slug' => 'rahasia', 'is_published' => false]);

        $this->get('/collections/rahasia')->assertNotFound();
        $this->get('/categories/tidak-ada')->assertNotFound();
    }

    public function test_collection_page_lists_its_published_products(): void
    {
        $collection = Collection::factory()->create(['slug' => 'denim', 'is_published' => true]);
        $in = Product::factory()->create(['name' => 'Celana Denim']);
        $in->collections()->attach($collection);
        Product::factory()->create(['name' => 'Kemeja Lain']);

        $this->get('/collections/denim')->assertOk()
            ->assertSee('Celana Denim')->assertDontSee('Kemeja Lain');
    }

    public function test_collections_index_and_category_page_only_show_published_content(): void
    {
        Collection::factory()->create(['name' => 'Koleksi Publik', 'is_published' => true]);
        Collection::factory()->create(['name' => 'Koleksi Draft', 'is_published' => false]);
        $category = Category::factory()->create(['name' => 'Outerwear', 'slug' => 'outerwear']);
        $product = Product::factory()->create(['name' => 'Jaket Kategori']);
        $product->categories()->attach($category);
        Product::factory()->unpublished()->create(['name' => 'Jaket Draft Kategori'])->categories()->attach($category);

        $this->get('/collections')->assertOk()->assertSee('Koleksi Publik')->assertDontSee('Koleksi Draft');
        $this->get('/categories/outerwear')->assertOk()->assertSee('Jaket Kategori')->assertDontSee('Jaket Draft Kategori');
    }

    public function test_search_filters_and_sorts_without_leaking_unpublished_products(): void
    {
        $category = Category::factory()->create(['slug' => 'outerwear']);
        $cheap = Product::factory()->create(['name' => 'Jaket Murah', 'price' => 100000, 'size_label' => 'M']);
        $pricey = Product::factory()->create(['name' => 'Jaket Mahal', 'price' => 400000, 'size_label' => 'L']);
        $cheap->categories()->attach($category);
        $pricey->categories()->attach($category);
        Product::factory()->unpublished()->create(['name' => 'Jaket Hidden']);

        $this->get('/search?q=Jaket')->assertOk()
            ->assertSee('Jaket Murah')->assertSee('Jaket Mahal')->assertDontSee('Jaket Hidden');

        $this->get('/search?category=outerwear&sort=price_asc')->assertOk()
            ->assertSeeInOrder(['Jaket Murah', 'Jaket Mahal']);

        $this->get('/search?size=L')->assertOk()->assertSee('Jaket Mahal')->assertDontSee('Jaket Murah');
    }

    public function test_search_handles_unknown_sort_missing_filter_and_empty_result(): void
    {
        Product::factory()->create(['name' => 'Jaket Biasa']);

        $this->get('/search?sort=drop_table;--')->assertOk()->assertSee('Jaket Biasa');
        $this->get('/search?category=tidak-ada')->assertOk()->assertSee('Produk tidak ditemukan');
        $this->get('/search?q='.str_repeat('a', 101))->assertStatus(302)->assertSessionHasErrors('q');
    }
}
