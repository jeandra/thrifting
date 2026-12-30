<?php

namespace App\Jobs;

use App\Mail\OrderCreated;
use App\Mail\OrderDelivered;
use App\Mail\OrderInvoice;
use App\Mail\OrderPaymentRetry;
use App\Mail\OrderPendingConfirmation;
use App\Mail\OrderShipped;
use App\Models\NotificationDelivery;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class SendOrderNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300, 900];

    public function __construct(public readonly int $orderId, public readonly string $type) {}

    public function handle(): void
    {
        $order = Order::query()->with(['user', 'shippingAddress', 'items'])->findOrFail($this->orderId);
        $mailable = $this->mailable($order, $this->type);

        Cache::lock('order-notification:'.$order->getKey().':'.$this->type, 30)->block(5, function () use ($order, $mailable): void {
            $delivery = NotificationDelivery::query()->firstOrCreate([
                'order_id' => $order->getKey(),
                'type' => $this->type,
            ]);

            if ($delivery->sent_at !== null) {
                return;
            }

            Mail::to($order->user->email)->send($mailable);
            $delivery->forceFill(['sent_at' => now()])->save();
        });
    }

    private function mailable(Order $order, string $type): Mailable
    {
        return match (true) {
            $type === 'order.created' => new OrderCreated($order),
            $type === 'payment.pending' => new OrderPendingConfirmation($order),
            $type === 'payment.paid' => new OrderInvoice($order),
            $type === 'order.shipped' => new OrderShipped($order),
            $type === 'order.delivered' => new OrderDelivered($order),
            preg_match('/^payment\.retry\.[1-9]\d*$/', $type) === 1 => new OrderPaymentRetry($order),
            default => throw new \InvalidArgumentException('Unsupported order notification type.'),
        };
    }
}
