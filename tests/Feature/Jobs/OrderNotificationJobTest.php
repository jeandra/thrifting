<?php

namespace Tests\Feature\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Jobs\SendOrderNotification;
use App\Mail\OrderCreated;
use App\Mail\OrderDelivered;
use App\Mail\OrderInvoice;
use App\Mail\OrderPaymentRetry;
use App\Mail\OrderPendingConfirmation;
use App\Mail\OrderShipped;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderNotificationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipped_notification_is_sent_once(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::Shipped, 'JNE-123');

        (new SendOrderNotification($order->id, 'order.shipped'))->handle();
        (new SendOrderNotification($order->id, 'order.shipped'))->handle();

        Mail::assertSent(OrderShipped::class, 1);
        $this->assertDatabaseHas('notification_deliveries', ['order_id' => $order->id, 'type' => 'order.shipped']);
    }

    public function test_delivered_notification_is_sent_once(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::Delivered, 'JNE-456');

        (new SendOrderNotification($order->id, 'order.delivered'))->handle();
        (new SendOrderNotification($order->id, 'order.delivered'))->handle();

        Mail::assertSent(OrderDelivered::class, 1);
        $this->assertDatabaseHas('notification_deliveries', ['order_id' => $order->id, 'type' => 'order.delivered']);
    }

    public function test_order_created_notification_is_sent_once(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::PendingPayment, '', PaymentStatus::Pending);

        (new SendOrderNotification($order->id, 'order.created'))->handle();
        (new SendOrderNotification($order->id, 'order.created'))->handle();

        Mail::assertSent(OrderCreated::class, 1);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->id,
            'type' => 'order.created',
        ]);
    }

    public function test_payment_pending_notification_is_sent_once(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::PendingPayment, '', PaymentStatus::Pending);

        (new SendOrderNotification($order->id, 'payment.pending'))->handle();
        (new SendOrderNotification($order->id, 'payment.pending'))->handle();

        Mail::assertSent(OrderPendingConfirmation::class, 1);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->id,
            'type' => 'payment.pending',
        ]);
    }

    public function test_payment_paid_notification_is_sent_once(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::Paid, '');

        (new SendOrderNotification($order->id, 'payment.paid'))->handle();
        (new SendOrderNotification($order->id, 'payment.paid'))->handle();

        Mail::assertSent(OrderInvoice::class, 1);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->id,
            'type' => 'payment.paid',
        ]);
    }

    public function test_payment_retry_notification_is_sent_once_per_attempt_type(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::PendingPayment, '', PaymentStatus::Pending);

        (new SendOrderNotification($order->id, 'payment.retry.2'))->handle();
        (new SendOrderNotification($order->id, 'payment.retry.2'))->handle();

        Mail::assertSent(OrderPaymentRetry::class, 1);
        $this->assertDatabaseHas('notification_deliveries', [
            'order_id' => $order->id,
            'type' => 'payment.retry.2',
        ]);
    }

    public function test_unknown_notification_type_is_rejected_before_recording_delivery(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::Paid, '');

        try {
            (new SendOrderNotification($order->id, 'order.unknown'))->handle();
            $this->fail('Expected an unsupported notification type to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame('Unsupported order notification type.', $exception->getMessage());
        }

        Mail::assertNothingSent();
        $this->assertDatabaseCount('notification_deliveries', 0);
    }

    private function order(OrderStatus $status, string $tracking, PaymentStatus $paymentStatus = PaymentStatus::Paid): Order
    {
        $user = User::factory()->create();

        return Order::query()->create([
            'user_id' => $user->id, 'order_number' => 'ORD-MAIL-'.fake()->unique()->numerify('###'),
            'status' => $status, 'payment_status' => $paymentStatus, 'subtotal' => 100000,
            'shipping_cost' => 0, 'total' => 100000, 'shipping_carrier' => $status === OrderStatus::PendingPayment ? null : 'JNE',
            'tracking_number' => $tracking !== '' ? $tracking : null, 'shipped_at' => $status === OrderStatus::PendingPayment ? null : now(),
            'delivered_at' => $status === OrderStatus::Delivered ? now() : null,
        ]);
    }
}
