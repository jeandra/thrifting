<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_edit_renders_media_controls_and_alt_text(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Media produk')
            ->assertSee('Teks alternatif')
            ->assertSee('Unggah foto');
    }

    public function test_admin_layout_renders_navigation_topbar_and_security_link(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('noindex,nofollow')
            ->assertSee('data-admin-nav-toggle', false)
            ->assertSee('aria-controls="admin-sidebar"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="admin-sidebar"', false)
            ->assertSee('Cari produk...')
            ->assertSee($admin->name)
            ->assertSee($admin->email);

        $this->assertMatchesRegularExpression('/<form[^>]*method="POST"[^>]*action="'.preg_quote(route('logout'), '/').'"/', $response->getContent());

        foreach ([
            'Dashboard' => route('admin.dashboard'),
            'Produk' => route('admin.products.index'),
            'Kategori' => route('admin.categories.index'),
            'Koleksi' => route('admin.collections.index'),
            'Pesanan' => route('admin.orders.index'),
            'Pelanggan' => route('admin.customers.index'),
            'Audit log' => route('admin.audit-logs.index'),
            'Keamanan' => route('admin.security.show'),
        ] as $label => $url) {
            $response->assertSee($label);
            $response->assertSee('href="'.$url.'"', false);
        }
    }

    public function test_admin_crud_pages_render_forms_and_tables(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Jaket']);
        Collection::factory()->create(['name' => 'Drop 01']);

        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk()->assertSee('Jaket');
        $this->actingAs($admin)->get(route('admin.categories.create'))->assertOk()->assertSee('Simpan');
        $this->actingAs($admin)->get(route('admin.collections.index'))->assertOk()->assertSee('Drop 01');
        $this->actingAs($admin)->get(route('admin.collections.create'))->assertOk()->assertSee('Simpan');
    }
}
