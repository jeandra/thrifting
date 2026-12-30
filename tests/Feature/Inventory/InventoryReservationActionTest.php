<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\InventoryReservationAction;
use App\Enums\ReservationStatus;
use App\Exceptions\InventoryReservationException;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryReservationActionTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        $user = User::factory()->create();

        return Order::query()->create([
            'user_id' => $user->id,
            'order_number' => 'ORD-'.fake()->unique()->numerify('######'),
            'subtotal' => 100000,
            'shipping_cost' => 0,
            'total' => 100000,
        ]);
    }

    public function test_reserving_stock_decrements_quantity(): void
    {
        $product = Product::factory()->limited(3)->create();

        $reservation = app(InventoryReservationAction::class)->reserve($this->order(), $product, 2);

        $this->assertSame(2, $reservation->quantity);
        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
    }

    public function test_duplicate_order_product_reservation_is_idempotent(): void
    {
        $product = Product::factory()->limited(3)->create();
        $order = $this->order();
        $action = app(InventoryReservationAction::class);

        $first = $action->reserve($order, $product, 2);
        $second = $action->reserve($order, $product, 2);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertSame(1, InventoryReservation::query()->count());
    }

    public function test_insufficient_stock_fails_without_mutation(): void
    {
        $product = Product::factory()->limited(1)->create();
        $order = $this->order();
        $action = app(InventoryReservationAction::class);

        $this->expectException(InventoryReservationException::class);
        try {
            $action->reserve($order, $product, 2);
        } finally {
            $this->assertSame(1, $product->fresh()->quantity);
            $this->assertSame(0, InventoryReservation::query()->count());
        }
    }

    public function test_confirm_is_idempotent_and_release_restores_once(): void
    {
        $product = Product::factory()->limited(3)->create();
        $action = app(InventoryReservationAction::class);
        $reservation = $action->reserve($this->order(), $product, 2);

        $confirmed = $action->confirm($reservation);
        $again = $action->confirm($confirmed);
        $this->assertSame($confirmed->id, $again->id);
        $this->assertSame(1, $product->fresh()->quantity);

        $this->expectException(InventoryReservationException::class);
        $action->release($again);
    }

    public function test_release_restores_quantity_exactly_once(): void
    {
        $product = Product::factory()->limited(3)->create();
        $action = app(InventoryReservationAction::class);
        $reservation = $action->reserve($this->order(), $product, 2);

        $released = $action->release($reservation);
        $action->release($released);

        $this->assertSame(3, $product->fresh()->quantity);
        $this->assertSame(ReservationStatus::Released, $released->fresh()->status);
    }

    public function test_expired_pending_reservations_can_be_released(): void
    {
        $product = Product::factory()->limited(3)->create();
        $action = app(InventoryReservationAction::class);
        $reservation = $action->reserve($this->order(), $product, 2, 1);
        $reservation->update(['expires_at' => now()->subMinute()]);

        $this->assertSame(1, $action->releaseExpired());
        $this->assertSame(3, $product->fresh()->quantity);
        $this->assertSame(ReservationStatus::Released, $reservation->fresh()->status);
        $this->assertSame(0, $action->releaseExpired());
    }
}
