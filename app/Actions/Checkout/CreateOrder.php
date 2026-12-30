<?php

namespace App\Actions\Checkout;

use App\Actions\Inventory\InventoryReservationAction;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CreateOrderException;
use App\Jobs\SendOrderNotification;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(private readonly InventoryReservationAction $reservations) {}

    /**
     * @param  Collection<int, CartLine>  $cartLines
     */
    public function execute(User $user, Address $address, Collection $cartLines, int $shippingCost = 0, int $ttl = 30): Order
    {
        if ($shippingCost < 0 || $ttl < 1 || $cartLines->isEmpty()) {
            throw new CreateOrderException('Order details are invalid.');
        }

        $order = DB::transaction(function () use ($user, $address, $cartLines, $shippingCost, $ttl): Order {
            $lines = $cartLines->values();
            $ids = $lines->map(fn (CartLine $line): int => $line->productId);

            if ($ids->contains(fn (int $id): bool => $id < 1) || $ids->unique()->count() !== $ids->count()) {
                throw new CreateOrderException('Order contains invalid products.');
            }
            if ($lines->contains(fn (CartLine $line): bool => ! $line->isAvailable() || $line->quantity < 1)) {
                throw new CreateOrderException('One or more products are unavailable.');
            }

            /** @var Collection<int, Product> $products */
            $products = Product::query()
                ->whereIn('id', $ids->sort()->values())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $ids->count()) {
                throw new CreateOrderException('One or more products are unavailable.');
            }

            $subtotal = 0;
            foreach ($lines as $line) {
                $product = $products->get($line->productId);
                if ($product === null || ! $product->isPurchasable() || $product->quantity < $line->quantity) {
                    throw new CreateOrderException('One or more products are unavailable.');
                }
                $subtotal += $product->price * $line->quantity;
            }

            $order = Order::query()->create([
                'user_id' => $user->getKey(),
                'order_number' => $this->orderNumber(),
                'status' => OrderStatus::PendingPayment,
                'payment_status' => PaymentStatus::Pending,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $subtotal + $shippingCost,
            ]);

            OrderAddress::query()->create([
                'order_id' => $order->getKey(),
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'line1' => $address->line1,
                'line2' => $address->line2,
                'city' => $address->city,
                'province' => $address->province,
                'postal_code' => $address->postal_code,
                'country' => $address->country,
            ]);

            foreach ($lines as $line) {
                $product = $products->get($line->productId);
                assert($product instanceof Product);
                $lineTotal = $product->price * $line->quantity;
                OrderItem::query()->create([
                    'order_id' => $order->getKey(),
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'size_label' => $product->size_label,
                    'quantity' => $line->quantity,
                    'unit_price' => $product->price,
                    'line_total' => $lineTotal,
                ]);
                $this->reservations->reserve($order, $product, $line->quantity, $ttl);
            }

            if ($order->subtotal !== $subtotal || $order->total !== $subtotal + $shippingCost) {
                throw new CreateOrderException('Order total validation failed.');
            }

            return $order;
        });

        SendOrderNotification::dispatch($order->getKey(), 'order.created');

        return $order;
    }

    private function orderNumber(): string
    {
        do {
            $number = 'ORD-'.strtoupper(bin2hex(random_bytes(12)));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
