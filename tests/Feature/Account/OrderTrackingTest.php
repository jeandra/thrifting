<?php

namespace Tests\Feature\Account;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_sees_order_timeline_and_delivery_tracking(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $user->id, 'order_number' => 'ORD-TRACK-123',
            'status' => OrderStatus::Shipped, 'payment_status' => 'paid',
            'subtotal' => 100000, 'shipping_cost' => 0, 'total' => 100000,
            'shipping_carrier' => 'JNE', 'tracking_number' => 'JNE-123', 'shipped_at' => now(),
        ]);

        $this->actingAs($user)->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee('Perjalanan pesanan')
            ->assertSee('Diproses')
            ->assertSee('JNE-123')
            ->assertSee('JNE');
    }

    public function test_customer_cannot_open_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $owner->id, 'order_number' => 'ORD-TRACK-456',
            'status' => OrderStatus::PendingPayment, 'payment_status' => 'pending',
            'subtotal' => 100000, 'shipping_cost' => 0, 'total' => 100000,
        ]);

        $this->actingAs($stranger)->get(route('account.orders.show', $order))->assertForbidden();
        $this->actingAs($stranger)->get(route('account.orders.invoice', $order))->assertForbidden();
    }
}
