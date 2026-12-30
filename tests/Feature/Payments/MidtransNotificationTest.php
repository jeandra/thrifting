<?php

namespace Tests\Feature\Payments;

use App\Actions\Checkout\CreateOrder;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class MidtransNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'server-key-for-tests';

    private const ORDER_ID = 'ORD-MIDTRANS-1';

    private const TOTAL = 469000;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => self::SERVER_KEY, 'midtrans.is_production' => false]);
    }

    public function test_settlement_marks_order_paid_and_confirms_reservation(): void
    {
        [$order, $payment, $product] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'settlement']))
            ->assertOk()
            ->assertJsonPath('payment_status', 'paid');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(ReservationStatus::Confirmed, $order->reservations()->first()->status);
        $this->assertSame(0, $product->fresh()->quantity, 'Stock was already held by the reservation and must stay sold.');
    }

    public function test_pending_notification_keeps_order_awaiting_payment(): void
    {
        [$order, $payment] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'pending']))
            ->assertOk();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(ReservationStatus::Pending, $order->reservations()->first()->status);
    }

    public function test_denied_payment_cancels_order_and_restores_stock(): void
    {
        $this->assertCancelsAndRestores('deny', PaymentStatus::Denied);
    }

    public function test_expired_payment_cancels_order_and_restores_stock(): void
    {
        $this->assertCancelsAndRestores('expire', PaymentStatus::Expired);
    }

    public function test_cancelled_payment_cancels_order_and_restores_stock(): void
    {
        $this->assertCancelsAndRestores('cancel', PaymentStatus::Cancelled);
    }

    public function test_failed_payment_cancels_order_and_restores_stock(): void
    {
        $this->assertCancelsAndRestores('failure', PaymentStatus::Failed);
    }

    public function test_refund_after_settlement_marks_order_refunded(): void
    {
        [$order, $payment] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'settlement']))->assertOk();
        $this->postJson('/webhooks/midtrans', $this->notification([
            'transaction_status' => 'refund',
            'transaction_id' => 'tx-refund',
        ]))->assertOk();

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
    }

    public function test_partial_refund_keeps_order_status_and_records_payment_state(): void
    {
        [$order, $payment] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'settlement']))->assertOk();
        $this->postJson('/webhooks/midtrans', $this->notification([
            'transaction_status' => 'partial_refund',
            'transaction_id' => 'tx-partial',
        ]))->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->fresh()->status);
    }

    public function test_captured_card_payment_with_challenge_fraud_status_stays_pending(): void
    {
        [$order, $payment] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification([
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]))->assertOk();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_captured_card_payment_with_accepted_fraud_status_is_paid(): void
    {
        [$order, $payment] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification([
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
        ]))->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_duplicate_settlement_is_idempotent(): void
    {
        [$order, $payment, $product] = $this->awaitingOrder();
        $payload = $this->notification(['transaction_status' => 'settlement']);

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(1, $order->fresh()->payment->events()->count(), 'Duplicate callbacks must not duplicate payment events.');
        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertSame(1, $order->reservations()->where('status', ReservationStatus::Confirmed->value)->count());
    }

    public function test_delayed_pending_notification_does_not_downgrade_a_paid_order(): void
    {
        [$order, $payment] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'settlement']))->assertOk();
        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'pending']))->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(2, $payment->fresh()->events()->count());
    }

    public function test_invalid_signature_is_rejected(): void
    {
        [$order, $payment] = $this->awaitingOrder();
        $payload = $this->notification(['transaction_status' => 'settlement']);
        $payload['signature_key'] = hash('sha512', 'tampered');

        $this->postJson('/webhooks/midtrans', $payload)->assertStatus(401);

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(0, $payment->fresh()->events()->count());
    }

    public function test_wrong_amount_is_rejected(): void
    {
        [$order, $payment] = $this->awaitingOrder();
        $payload = $this->notification(['transaction_status' => 'settlement', 'gross_amount' => '1000.00']);

        $this->postJson('/webhooks/midtrans', $payload)->assertStatus(422);

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(0, $payment->fresh()->events()->count());
    }

    public function test_unknown_order_id_is_rejected(): void
    {
        $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification([
            'transaction_status' => 'settlement',
            'order_id' => 'ORD-DOES-NOT-EXIST',
        ]))->assertStatus(422);

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(PaymentStatus::Pending, Payment::query()->first()->status);
    }

    public function test_fractional_rupiah_amount_is_rejected(): void
    {
        [$order] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification([
            'transaction_status' => 'settlement',
            'gross_amount' => '468999.50',
        ]))->assertStatus(422);

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_signature_key_is_not_persisted_with_the_event_payload(): void
    {
        [$order] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => 'settlement']))->assertOk();

        $payload = $order->fresh()->payment->events()->first()->payload;

        $this->assertIsArray($payload);
        $this->assertArrayNotHasKey('signature_key', $payload);
        $this->assertSame(self::ORDER_ID, $payload['order_id']);
        $this->assertSame('settlement', $payload['transaction_status']);
    }

    private function assertCancelsAndRestores(string $transactionStatus, PaymentStatus $expected): void
    {
        [$order, $payment, $product] = $this->awaitingOrder();

        $this->postJson('/webhooks/midtrans', $this->notification(['transaction_status' => $transactionStatus]))
            ->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame($expected, $payment->fresh()->status);
        $this->assertSame(ReservationStatus::Released, $order->reservations()->first()->status);
        $this->assertSame(1, $product->fresh()->quantity, 'Releasing the reservation must return the one-of-one item to stock.');
    }

    /**
     * @return array{0: Order, 1: Payment, 2: Product}
     */
    private function awaitingOrder(): array
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create();
        $product = Product::factory()->create(['price' => self::TOTAL, 'quantity' => 1]);

        $order = app(CreateOrder::class)->execute(
            $user,
            $address,
            new Collection([new CartLine($product->getKey(), $product, 1)]),
        );

        $order->forceFill(['midtrans_order_id' => self::ORDER_ID])->save();

        $payment = Payment::query()->create([
            'order_id' => $order->getKey(),
            'gateway_order_id' => self::ORDER_ID,
            'amount' => $order->total,
        ]);

        return [$order->refresh(), $payment, $product];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function notification(array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => self::ORDER_ID,
            'status_code' => '200',
            'gross_amount' => number_format(self::TOTAL, 2, '.', ''),
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-1',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'currency' => 'IDR',
            'transaction_time' => '2026-12-16 10:00:00',
        ], $overrides);

        $signature = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        $payload['signature_key'] = $signature;

        return $payload;
    }
}
