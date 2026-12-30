<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_pages_render_and_unknown_slug_is_404(): void
    {
        foreach (['shipping', 'refund', 'privacy', 'terms'] as $slug) {
            $this->get("/policies/{$slug}")->assertOk();
        }

        $this->get('/policies/tidak-ada')->assertNotFound();
    }

    public function test_storefront_has_no_dead_hash_links_and_footer_policy_links_resolve(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertStringContainsString(url('/policies/shipping'), $html);
    }
}
