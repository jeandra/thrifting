<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStateMachineTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_transition_is_persisted(): void
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'order_number' => 'ORD-TEST-1',
            'status' => OrderStatus::PendingPayment,
            'payment_status' => 'pending',
            'subtotal' => 100000,
            'shipping_cost' => 10000,
            'total' => 110000,
        ]);

        app(OrderStateMachine::class)->transition($order, OrderStatus::Paid);

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'order_number' => 'ORD-TEST-2',
            'status' => OrderStatus::PendingPayment,
            'payment_status' => 'pending',
            'subtotal' => 100000,
            'shipping_cost' => 10000,
            'total' => 110000,
        ]);

        $this->expectException(InvalidOrderTransition::class);
        app(OrderStateMachine::class)->transition($order, OrderStatus::Shipped);
    }
}
