<?php

namespace Tests\Feature\Checkout;

use App\Actions\Checkout\CreateOrder;
use App\Data\CartLine;
use App\Exceptions\CreateOrderException;
use App\Models\Address;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_snapshots_order_items_and_address_and_calculates_total_from_products(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create([
            'recipient_name' => 'Siti Pembeli', 'phone' => '08123456789',
            'line1' => 'Jl. Mawar 1', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'postal_code' => '40111',
        ]);
        $first = Product::factory()->create(['name' => 'Jaket Denim', 'price' => 150000, 'quantity' => 5]);
        $second = Product::factory()->create(['name' => 'Kemeja Katun', 'price' => 80000, 'quantity' => 5]);

        $order = app(CreateOrder::class)->execute($user, $address, new Collection([
            new CartLine($first->id, $first, 2), new CartLine($second->id, $second, 1),
        ]), 25000);

        $this->assertSame(380000, $order->subtotal);
        $this->assertSame(25000, $order->shipping_cost);
        $this->assertSame(405000, $order->total);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'subtotal' => 380000, 'shipping_cost' => 25000, 'total' => 405000]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $first->id, 'product_name' => 'Jaket Denim', 'quantity' => 2, 'unit_price' => 150000, 'line_total' => 300000]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $second->id, 'quantity' => 1, 'unit_price' => 80000, 'line_total' => 80000]);
        $this->assertDatabaseHas('order_addresses', ['order_id' => $order->id, 'recipient_name' => 'Siti Pembeli', 'line1' => 'Jl. Mawar 1', 'postal_code' => '40111']);
        $this->assertDatabaseCount('inventory_reservations', 2);
    }

    public function test_it_reserves_multiple_items_and_decrements_stock(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();
        $a = Product::factory()->limited(5)->create();
        $b = Product::factory()->limited(4)->create();

        $order = app(CreateOrder::class)->execute($user, $address, new Collection([
            new CartLine($a->id, $a, 3), new CartLine($b->id, $b, 2),
        ]));

        $this->assertSame(2, $a->fresh()->quantity);
        $this->assertSame(2, $b->fresh()->quantity);
        $this->assertDatabaseHas('inventory_reservations', ['order_id' => $order->id, 'product_id' => $a->id, 'quantity' => 3]);
        $this->assertDatabaseHas('inventory_reservations', ['order_id' => $order->id, 'product_id' => $b->id, 'quantity' => 2]);
    }

    public function test_insufficient_stock_rolls_back_everything(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();
        $ok = Product::factory()->limited(3)->create();
        $short = Product::factory()->limited(1)->create();

        $this->expectException(CreateOrderException::class);
        try {
            app(CreateOrder::class)->execute($user, $address, new Collection([
                new CartLine($ok->id, $ok, 2), new CartLine($short->id, $short, 2),
            ]));
        } finally {
            $this->assertDatabaseCount('orders', 0);
            $this->assertDatabaseCount('order_items', 0);
            $this->assertDatabaseCount('order_addresses', 0);
            $this->assertDatabaseCount('inventory_reservations', 0);
            $this->assertSame(3, $ok->fresh()->quantity);
            $this->assertSame(1, $short->fresh()->quantity);
        }
    }

    public function test_unavailable_product_is_rejected_without_mutation(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();
        $product = Product::factory()->unpublished()->create();

        $this->expectException(CreateOrderException::class);
        app(CreateOrder::class)->execute($user, $address, new Collection([
            new CartLine($product->id, $product, 1),
        ]));
        $this->assertDatabaseCount('orders', 0);
    }
}
