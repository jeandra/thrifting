<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CreateMidtransTransactionException;
use App\Jobs\SendOrderNotification;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CreateMidtransTransaction
{
    public function __construct(private readonly MidtransClientInterface $client) {}

    public function execute(Order $order): Payment
    {
        if (OrderStatus::from((string) $order->getRawOriginal('status')) !== OrderStatus::PendingPayment) {
            throw new CreateMidtransTransactionException('Only orders awaiting payment can be sent to Midtrans.');
        }

        if (! Payment::query()->where('order_id', $order->getKey())->exists()) {
            Payment::query()->create([
                'order_id' => $order->getKey(), 'gateway_order_id' => $order->order_number,
                'amount' => $order->total, 'currency' => 'IDR', 'status' => PaymentStatus::Pending,
                'attempt' => 1,
            ]);
        }

        [$payment, $tokenCreated] = $this->withLock($order, false);

        if ($tokenCreated) {
            SendOrderNotification::dispatch($order->getKey(), 'payment.pending');
        }

        return $payment;
    }

    public function retry(Order $order): Payment
    {
        [$payment, $tokenCreated] = $this->withLock($order, true);

        if ($tokenCreated) {
            SendOrderNotification::dispatch($order->getKey(), 'payment.retry.'.$payment->attempt);
        }

        return $payment;
    }

    /**
     * @return array{0: Payment, 1: bool}
     */
    private function withLock(Order $order, bool $retry): array
    {
        /** @var array{0: Payment, 1: bool} $result */
        $result = Cache::lock('midtrans:snap:'.$order->getKey(), 10)->block(10, function () use ($order, $retry): array {
            return DB::transaction(function () use ($order, $retry): array {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
                if (OrderStatus::from((string) $locked->getRawOriginal('status')) !== OrderStatus::PendingPayment) {
                    throw new CreateMidtransTransactionException('Only orders awaiting payment can be sent to Midtrans.');
                }
                $payment = Payment::query()->where('order_id', $locked->getKey())->lockForUpdate()->first();
                if ($retry) {
                    if ($payment === null) {
                        throw new CreateMidtransTransactionException('This order has no payment to retry.');
                    }
                    $payment->forceFill([
                        'attempt' => ((int) $payment->attempt) + 1,
                        'gateway_order_id' => $locked->order_number.'-R'.(((int) $payment->attempt) + 1),
                        'gateway_transaction_id' => null, 'snap_token' => null, 'status' => PaymentStatus::Pending,
                    ])->save();
                } else {
                    $payment ??= Payment::query()->create([
                        'order_id' => $locked->getKey(), 'gateway_order_id' => $locked->order_number,
                        'amount' => $locked->total, 'currency' => 'IDR', 'status' => PaymentStatus::Pending,
                        'attempt' => 1,
                    ]);
                }
                $locked->forceFill(['midtrans_order_id' => $payment->gateway_order_id])->save();
                if ($payment->snap_token) {
                    return [$payment->refresh(), false];
                }
                $token = $this->client->getSnapToken($this->params($locked, $payment));
                $payment->forceFill(['snap_token' => $token])->save();

                return [$payment->refresh(), true];
            });
        });

        return $result;
    }

    private function params(Order $order, Payment $payment): array
    {
        $order->loadMissing(['items', 'user', 'shippingAddress']);
        $items = $order->items->map(fn ($item) => ['id' => (string) $item->product_id, 'price' => (int) $item->unit_price, 'quantity' => (int) $item->quantity, 'name' => $item->product_name])->values()->all();
        if ($order->shipping_cost > 0) {
            $items[] = ['id' => 'shipping', 'price' => (int) $order->shipping_cost, 'quantity' => 1, 'name' => 'Shipping'];
        }
        $address = $order->shippingAddress;

        return ['transaction_details' => ['order_id' => $payment->gateway_order_id, 'gross_amount' => (int) $order->total], 'item_details' => $items, 'customer_details' => ['first_name' => $order->user->name, 'email' => $order->user->email, 'phone' => $address?->phone, 'shipping_address' => ['first_name' => $address?->recipient_name, 'address' => $address?->line1, 'city' => $address?->city, 'postal_code' => $address?->postal_code, 'country_code' => 'IDN']]];
    }
}
