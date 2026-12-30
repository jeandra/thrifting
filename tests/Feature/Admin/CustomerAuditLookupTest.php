<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuditLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_customers_and_see_paid_total_without_admin_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['name' => 'Budi Pelanggan', 'email' => 'budi@example.test']);
        Order::query()->create([
            'user_id' => $customer->id, 'order_number' => 'ORD-CUSTOMER', 'status' => OrderStatus::Paid,
            'payment_status' => PaymentStatus::Paid, 'subtotal' => 250000, 'shipping_cost' => 0, 'total' => 250000,
        ]);

        $this->actingAs($admin)->get(route('admin.customers.index', ['q' => 'budi']))
            ->assertOk()->assertSee('Budi Pelanggan')->assertSee('250.000');
        $this->actingAs($admin)->get(route('admin.customers.index', ['q' => 'admin']))
            ->assertOk()
            ->assertSee('Tidak ada pelanggan.')
            ->assertViewHas('customers', fn ($customers) => $customers->getCollection()->doesntContain('id', $admin->id));
    }
}
