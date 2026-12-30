<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_move_paid_order_through_fulfillment(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->order(OrderStatus::Paid);

        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), ['action' => 'process'])->assertSessionHas('status');
        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), ['action' => 'pack'])->assertSessionHas('status');
        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), ['action' => 'ship', 'carrier' => 'JNE', 'tracking_number' => 'JNE-123'])->assertSessionHas('status');
        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), ['action' => 'deliver'])->assertSessionHas('status');

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipped_at);
        $this->assertNotNull($order->fresh()->delivered_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_changed']);
    }

    public function test_shipping_requires_carrier_and_tracking_number(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->order(OrderStatus::Packed);

        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), ['action' => 'ship'])
            ->assertSessionHasErrors(['carrier', 'tracking_number']);
    }

    public function test_customer_cannot_change_fulfillment(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(OrderStatus::Paid);

        $this->actingAs($customer)->patch(route('admin.orders.fulfillment', $order), ['action' => 'process'])->assertForbidden();
    }

    private function order(OrderStatus $status): Order
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $order = Order::query()->create([
            'user_id' => $user->id, 'order_number' => 'ORD-'.fake()->unique()->numerify('######'),
            'status' => $status, 'payment_status' => 'paid', 'subtotal' => $product->price,
            'shipping_cost' => 0, 'total' => $product->price,
        ]);

        return $order;
    }
}
