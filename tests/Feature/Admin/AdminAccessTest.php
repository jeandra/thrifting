<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            'admin.dashboard',
            'admin.products.index',
            'admin.categories.index',
            'admin.collections.index',
            'admin.orders.index',
            'admin.customers.index',
            'admin.audit-logs.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('noindex,nofollow');
        }
    }

    public function test_admin_without_two_factor_is_redirected_to_security_setup(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.security.show'));
    }

    public function test_customer_cannot_open_product_edit(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.products.edit', $product))
            ->assertForbidden();
    }
}
