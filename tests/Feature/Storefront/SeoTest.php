<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_have_unique_title_meta_description_and_canonical_without_query(): void
    {
        Product::factory()->create(['name' => 'Jaket SEO', 'slug' => 'jaket-seo']);

        $home = $this->get('/')->assertOk();
        $home->assertSee('<link rel="canonical" href="'.url('/').'">', false);
        $home->assertSee('<meta name="description"', false);
        $this->assertMatchesRegularExpression('/<title>[^<]+<\/title>/', $home->getContent());

        $search = $this->get('/search?q=jaket')->assertOk();
        $search->assertSee('<link rel="canonical" href="'.url('/search').'">', false);

        $this->get('/cart')->assertOk()->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        $this->get('/login')->assertOk()->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        $this->get('/products/jaket-seo')->assertOk()->assertSee('<meta name="robots" content="index,follow">', false);
    }
}
