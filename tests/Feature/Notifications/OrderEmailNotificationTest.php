<?php

namespace Tests\Feature\Notifications;

use App\Actions\Checkout\CreateOrder;
use App\Actions\Payments\CreateMidtransTransaction;
use App\Actions\Payments\HandleMidtransNotification;
use App\Data\CartLine;
use App\Jobs\SendOrderNotification;
use App\Mail\OrderCreated;
use App\Mail\OrderInvoice;
use App\Mail\OrderPaymentRetry;
use App\Mail\OrderPendingConfirmation;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\Support\FakeMidtransClient;
use Tests\TestCase;

class OrderEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'server-key-for-tests';

    private FakeMidtransClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => self::SERVER_KEY, 'midtrans.is_production' => false]);
        Mail::fake();

        $this->client = new FakeMidtransClient;
        $this->app->instance(MidtransClientInterface::class, $this->client);
    }

    public function test_order_creation_sends_the_created_email_once(): void
    {
        [$order, $user] = $this->awaitingOrder();

        Mail::assertSent(OrderCreated::class, 1);
        Mail::assertSent(OrderCreated::class, fn (OrderCreated $mail): bool => $mail->hasTo($user->email)
            && $mail->order->is($order));

        (new SendOrderNotification($order->getKey(), 'order.created'))->handle();

        Mail::assertSent(OrderCreated::class, 1);
    }

    public function test_creating_the_payment_token_sends_the_pending_email_once(): void
    {
        [$order] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);

        $action->execute($order);
        $action->execute($order->fresh());

        Mail::assertSent(OrderPendingConfirmation::class, 1);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->getKey(),
            'type' => 'payment.pending',
        ]);
    }

    public function test_each_payment_retry_attempt_sends_one_retry_email(): void
    {
        [$order] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);
        $action->execute($order);

        $this->client->token = 'snap-token-2';
        $action->retry($order->fresh());

        Mail::assertSent(OrderPaymentRetry::class, 1);

        (new SendOrderNotification($order->getKey(), 'payment.retry.2'))->handle();
        Mail::assertSent(OrderPaymentRetry::class, 1);

        $this->client->token = 'snap-token-3';
        $action->retry($order->fresh());

        Mail::assertSent(OrderPaymentRetry::class, 2);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->getKey(),
            'type' => 'payment.retry.2',
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->getKey(),
            'type' => 'payment.retry.3',
        ]);
        $this->assertDatabaseCount('notification_deliveries', 4);
    }

    public function test_duplicate_settlement_webhooks_send_only_one_paid_email(): void
    {
        [$order] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);
        Mail::assertNotSent(OrderInvoice::class);

        $payload = $this->notification($order, ['transaction_status' => 'settlement']);

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        Mail::assertSent(OrderInvoice::class, 1);

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        $this->postJson('/webhooks/midtrans', $this->notification($order, ['transaction_status' => 'pending']))->assertOk();

        Mail::assertSent(OrderInvoice::class, 1);
        $this->assertSame(1, $order->fresh()->notificationDeliveries()->where('type', 'payment.paid')->count());
    }

    public function test_reconciliation_sends_the_paid_email_once(): void
    {
        [$order] = $this->awaitingOrder();
        app(CreateMidtransTransaction::class)->execute($order);
        $notifications = app(HandleMidtransNotification::class);

        $notifications->recordStatus($order->fresh(), 'settlement', 'accept', 'tx-reconcile');

        Mail::assertSent(OrderInvoice::class, 1);

        $notifications->recordStatus($order->fresh(), 'settlement', 'accept', 'tx-reconcile');
        $notifications->recordStatus($order->fresh(), 'pending', null, 'tx-reconcile-pending');

        Mail::assertSent(OrderInvoice::class, 1);
        $this->assertSame(1, $order->fresh()->notificationDeliveries()->where('type', 'payment.paid')->count());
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
            'order_id' => (string) $order->fresh()->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($order->total, 2, '.', ''),
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-email-1',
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
