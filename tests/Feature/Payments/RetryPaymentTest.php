<?php

namespace Tests\Feature\Payments;

use App\Actions\Checkout\CreateOrder;
use App\Actions\Payments\CreateMidtransTransaction;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\CreateMidtransTransactionException;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Support\FakeMidtransClient;
use Tests\TestCase;

class RetryPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'server-key-for-tests';

    private FakeMidtransClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => self::SERVER_KEY, 'midtrans.is_production' => false]);

        $this->client = new FakeMidtransClient;
        $this->app->instance(MidtransClientInterface::class, $this->client);
    }

    public function test_retry_opens_a_new_gateway_attempt_with_a_fresh_token(): void
    {
        [$order] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);

        $first = $action->execute($order);
        $this->assertSame($order->order_number, $first->gateway_order_id);

        $this->client->token = 'snap-token-2';
        $second = $action->retry($order);

        $this->assertSame($order->order_number.'-R2', $second->gateway_order_id);
        $this->assertSame(2, $second->attempt);
        $this->assertSame('snap-token-2', $second->getRawOriginal('snap_token'));
        $this->assertSame(PaymentStatus::Pending, $second->status);
        $this->assertSame($order->order_number.'-R2', $order->fresh()->midtrans_order_id);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_every_retry_keeps_counting_attempts(): void
    {
        [$order] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);

        $action->execute($order);
        $action->retry($order);
        $third = $action->retry($order);

        $this->assertSame($order->order_number.'-R3', $third->gateway_order_id);
        $this->assertSame(3, $third->attempt);
    }

    public function test_retry_is_rejected_once_the_order_is_paid(): void
    {
        [$order] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);

        $order->forceFill(['status' => OrderStatus::Paid->value])->save();

        $this->expectException(CreateMidtransTransactionException::class);

        app(CreateMidtransTransaction::class)->retry($order->fresh());
    }

    public function test_a_late_notification_for_a_superseded_attempt_changes_nothing(): void
    {
        [$order] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);
        $action->execute($order);
        $action->retry($order);

        $this->postJson('/webhooks/midtrans', $this->notification($order, [
            'order_id' => $order->order_number,
            'status_code' => '407',
            'transaction_status' => 'expire',
        ]))->assertOk();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(ReservationStatus::Pending, $order->reservations()->first()->status);
        $this->assertDatabaseCount('payment_events', 1);
    }

    public function test_the_current_attempt_still_settles_the_order(): void
    {
        [$order, , $product] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);
        $action->execute($order);
        $action->retry($order);

        $this->postJson('/webhooks/midtrans', $this->notification($order, [
            'order_id' => $order->order_number.'-R2',
        ]))->assertOk()->assertJsonPath('payment_status', 'paid');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(ReservationStatus::Confirmed, $order->reservations()->first()->status);
        $this->assertSame(0, $product->fresh()->quantity);
    }

    public function test_the_owner_can_open_a_new_attempt_from_the_payment_page(): void
    {
        [$order, $user] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);

        $this->actingAs($user)
            ->post(route('checkout.retry', $order))
            ->assertRedirect(route('checkout.pay', $order));

        $this->assertDatabaseHas('payments', ['order_id' => $order->getKey(), 'attempt' => 2]);
    }

    public function test_another_user_cannot_open_a_new_attempt(): void
    {
        [$order] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);

        $this->actingAs(User::factory()->create())
            ->post(route('checkout.retry', $order))
            ->assertForbidden();

        $this->assertDatabaseHas('payments', ['order_id' => $order->getKey(), 'attempt' => 1]);
    }

    /**
     * @return array{0: Order, 1: User, 2: Product}
     */
    private function awaitingOrder(): array
    {
        $user = User::factory()->create(['email' => 'pembeli@example.test']);
        $address = Address::factory()->for($user)->create();
        $product = Product::factory()->create(['price' => 469000, 'quantity' => 1]);

        $order = app(CreateOrder::class)->execute(
            $user,
            $address,
            new Collection([new CartLine($product->getKey(), $product, 1)]),
        );

        return [$order->refresh(), $user, $product];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function notification(Order $order, array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => (string) $order->getRawOriginal('midtrans_order_id'),
            'status_code' => '200',
            'gross_amount' => number_format($order->total, 2, '.', ''),
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-retry-1',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'currency' => 'IDR',
            'transaction_time' => '2026-12-16 10:00:00',
        ], $overrides);

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        return $payload;
    }
}
