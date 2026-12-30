<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdp_shows_thrift_disclosure_fields_and_product_json_ld(): void
    {
        $product = Product::factory()->create([
            'name' => 'Jaket Vintage 90s',
            'slug' => 'jaket-vintage-90s',
            'price' => 469000,
            'compare_at_price' => 599000,
            'brand' => 'Levi\'s',
            'size_label' => 'L',
            'measurements' => ['chest_cm' => 56, 'length_cm' => 70],
            'material' => 'Denim',
            'color' => 'Biru',
            'defects' => 'Ada noda kecil di bagian manset kanan.',
            'care_instructions' => 'Cuci tangan dengan air dingin.',
        ]);
        ProductImage::factory()->create(['product_id' => $product->id, 'alt_text' => 'Foto depan jaket', 'is_primary' => true]);

        $response = $this->get('/products/jaket-vintage-90s')->assertOk()
            ->assertSee('Jaket Vintage 90s')
            ->assertSee('Rp 469.000')
            ->assertSee('One of One')
            ->assertSee('Good')
            ->assertSee('L')
            ->assertSee('56')
            ->assertSee('Denim')
            ->assertSee('Ada noda kecil di bagian manset kanan.')
            ->assertSee('Cuci tangan dengan air dingin.')
            ->assertSee('Tambah ke keranjang')
            ->assertSee('alt="Foto depan jaket"', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Product', $schema['@type']);
        $this->assertSame(469000, $schema['offers']['price']);
        $this->assertSame('IDR', $schema['offers']['priceCurrency']);
        $this->assertSame('InStock', $schema['offers']['availability']);
    }

    public function test_pdp_sold_out_state_and_related_products_hide_unavailable_items(): void
    {
        $soldOut = Product::factory()->soldOut()->create(['name' => 'Kemeja SoldOut', 'slug' => 'kemeja-soldout']);
        $product = Product::factory()->create(['name' => 'Jaket Utama', 'slug' => 'jaket-utama']);
        $category = Category::factory()->create();
        foreach ([$product, $soldOut] as $item) {
            $item->categories()->attach($category);
        }
        Product::factory()->create(['name' => 'Jaket Related Available'])->categories()->attach($category);
        Product::factory()->unpublished()->create(['name' => 'Jaket Related Draft'])->categories()->attach($category);

        $this->get('/products/kemeja-soldout')->assertOk()
            ->assertSee('Stok habis')
            ->assertDontSee('Tambah ke keranjang');

        $this->get('/products/jaket-utama')->assertOk()
            ->assertSee('Jaket Related Available')
            ->assertDontSee('Kemeja SoldOut')
            ->assertDontSee('Jaket Related Draft');
    }

    public function test_unpublished_product_returns_404(): void
    {
        Product::factory()->unpublished()->create(['slug' => 'draft-item']);

        $this->get('/products/draft-item')->assertNotFound();
    }

    public function test_product_name_with_script_tag_is_escaped_in_html_and_json_ld(): void
    {
        $product = Product::factory()->create(['name' => 'Jaket </script><script>alert(1)</script>', 'slug' => 'xss-test']);

        $response = $this->get('/products/xss-test')->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $html);
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($product->name, $schema['name']);
    }
}
