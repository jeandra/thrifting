<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;

final class OrderStateMachine
{
    /**
     * @var array<string, list<OrderStatus>>
     */
    private const TRANSITIONS = [
        'pending_payment' => [OrderStatus::Paid, OrderStatus::Cancelled],
        'paid' => [OrderStatus::Processing, OrderStatus::Refunded, OrderStatus::Cancelled],
        'processing' => [OrderStatus::Packed, OrderStatus::Refunded],
        'packed' => [OrderStatus::Shipped],
        'shipped' => [OrderStatus::Delivered],
        'delivered' => [OrderStatus::Refunded],
        'cancelled' => [],
        'refunded' => [],
    ];

    public function transition(Order $order, OrderStatus $to): Order
    {
        $from = OrderStatus::from((string) $order->getRawOriginal('status'));

        if (! $this->canTransition($from, $to)) {
            throw new InvalidOrderTransition("Cannot transition order from {$from->value} to {$to->value}.");
        }

        $order->status = $to->value;
        $order->save();

        return $order;
    }

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value], true);
    }
}
