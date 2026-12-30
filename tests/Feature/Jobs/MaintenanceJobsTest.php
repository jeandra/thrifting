<?php

namespace Tests\Feature\Jobs;

use App\Actions\Checkout\CreateOrder;
use App\Actions\Payments\CreateMidtransTransaction;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\CreateMidtransTransactionException;
use App\Jobs\ReconcilePendingPayments;
use App\Jobs\ReleaseExpiredReservations;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Support\FakeMidtransClient;
use Tests\TestCase;

class MaintenanceJobsTest extends TestCase
{
    use RefreshDatabase;

    private FakeMidtransClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => 'server-key-for-tests', 'midtrans.is_production' => false]);

        $this->client = new FakeMidtransClient;
        $this->app->instance(MidtransClientInterface::class, $this->client);
    }

    public function test_expired_reservations_release_stock_and_cancel_the_order(): void
    {
        [$order, $product] = $this->awaitingOrder(ttl: 1);

        $this->travel(2)->minutes();

        dispatch_sync(new ReleaseExpiredReservations);

        $this->assertSame(ReservationStatus::Released, $order->reservations()->first()->status);
        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_live_reservations_are_left_alone(): void
    {
        [$order, $product] = $this->awaitingOrder(ttl: 30);

        dispatch_sync(new ReleaseExpiredReservations);

        $this->assertSame(ReservationStatus::Pending, $order->reservations()->first()->status);
        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_reconciliation_applies_a_gateway_settlement(): void
    {
        [$order, $product] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);

        $this->travel(20)->minutes();
        $this->client->statuses[$order->order_number] = [
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'tx-reconcile-1',
        ];

        dispatch_sync(new ReconcilePendingPayments);

        $this->assertSame(1, $this->client->statusCalls);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame(ReservationStatus::Confirmed, $order->reservations()->first()->status);
        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertSame('tx-reconcile-1', $order->fresh()->payment?->gateway_transaction_id);
    }

    public function test_reconciliation_cancels_an_expired_payment_and_returns_stock(): void
    {
        [$order, $product] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);

        $this->travel(20)->minutes();
        $this->client->statuses[$order->order_number] = ['transaction_status' => 'expire'];

        dispatch_sync(new ReconcilePendingPayments);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Expired, $order->fresh()->payment_status);
        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertSame(ReservationStatus::Released, $order->reservations()->first()->status);
    }

    public function test_reconciliation_skips_orders_without_a_token_or_that_are_too_young(): void
    {
        [$order] = $this->awaitingOrder();

        dispatch_sync(new ReconcilePendingPayments);
        $this->assertSame(0, $this->client->statusCalls, 'No Snap token means nothing to look up.');

        app(CreateMidtransTransaction::class)->execute($order);
        dispatch_sync(new ReconcilePendingPayments);
        $this->assertSame(0, $this->client->statusCalls, 'Orders younger than the grace period are left alone.');
    }

    public function test_reconciliation_survives_a_gateway_outage(): void
    {
        [$order] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);

        $this->travel(20)->minutes();
        $this->client->statusFailure = new CreateMidtransTransactionException('Midtrans status lookup failed.');

        dispatch_sync(new ReconcilePendingPayments);

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertDatabaseCount('payment_events', 0);
    }

    /**
     * @return array{0: Order, 1: Product}
     */
    private function awaitingOrder(int $ttl = 30): array
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();
        $product = Product::factory()->create(['price' => 469000, 'quantity' => 1]);

        $order = app(CreateOrder::class)->execute(
            $user,
            $address,
            new Collection([new CartLine($product->getKey(), $product, 1)]),
            0,
            $ttl,
        );

        return [$order->refresh(), $product];
    }
}
