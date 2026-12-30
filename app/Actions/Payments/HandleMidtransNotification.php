<?php

namespace App\Actions\Payments;

use App\Actions\Inventory\InventoryReservationAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidMidtransNotification;
use App\Exceptions\InvalidMidtransSignature;
use App\Exceptions\InventoryReservationException;
use App\Jobs\SendOrderNotification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Orders\OrderStateMachine;
use App\Services\Payments\MidtransSignatureVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HandleMidtransNotification
{
    /** Metadata worth keeping for reconciliation; secrets and card data are dropped. */
    private const PAYLOAD_FIELDS = [
        'order_id', 'status_code', 'transaction_status', 'fraud_status', 'transaction_id',
        'payment_type', 'gross_amount', 'currency', 'transaction_time', 'settlement_time',
    ];

    private const CANCELLING_STATUSES = [
        PaymentStatus::Denied, PaymentStatus::Cancelled, PaymentStatus::Expired, PaymentStatus::Failed,
    ];

    public function __construct(
        private readonly MidtransSignatureVerifier $verifier,
        private readonly OrderStateMachine $orders,
        private readonly InventoryReservationAction $reservations,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): Payment
    {
        $orderId = $this->string($payload, 'order_id');
        $statusCode = $this->string($payload, 'status_code');
        $grossAmount = $this->string($payload, 'gross_amount');
        $transactionStatus = $this->string($payload, 'transaction_status');
        $signature = $this->string($payload, 'signature_key');

        if (! $this->verifier->isValid($payload)) {
            throw new InvalidMidtransSignature('Midtrans notification signature is invalid.');
        }

        $amount = $this->rupiah($grossAmount);
        $target = $this->targetStatus($transactionStatus, $payload['fraud_status'] ?? null);
        $eventId = hash('sha256', implode('|', [$orderId, $statusCode, $transactionStatus, $signature]));

        /** @var array{0: Payment, 1: string|null} $outcome */
        $outcome = DB::transaction(function () use ($orderId, $amount, $target, $eventId, $payload): array {
            [$order, $payment] = $this->lockOrderAndPayment($orderId);

            if ($payment->getKey() === null) {
                throw InvalidMidtransNotification::missingPayment($orderId);
            }
            if ($payment->amount !== $order->total) {
                // A diverged local total is a data problem, not a gateway problem.
                throw InvalidMidtransNotification::amountMismatch($order->total, $payment->amount);
            }
            if ($amount !== $order->total) {
                throw InvalidMidtransNotification::amountMismatch($order->total, $amount);
            }

            if (PaymentEvent::query()->where('event_id', $eventId)->exists()) {
                return [$payment->refresh(), null];
            }

            PaymentEvent::query()->create([
                'payment_id' => $payment->getKey(),
                'event_id' => $eventId,
                'status' => $target->value,
                'payload' => $this->sanitize($payload),
                'received_at' => now(),
            ]);

            // A superseded retry attempt can still notify (e.g. a late "expire"): record it, change nothing.
            if ((string) $payment->gateway_order_id !== $orderId) {
                return [$payment->refresh(), null];
            }

            $notification = $this->applyIfChanged($order, $payment, $target);

            return [$payment->refresh(), $notification];
        });

        if ($outcome[1] !== null) {
            SendOrderNotification::dispatch($outcome[0]->order_id, $outcome[1]);
        }

        return $outcome[0];
    }

    /**
     * Applies a status fetched server-side by the reconciliation job (no notification signature involved).
     */
    public function recordStatus(Order $order, string $transactionStatus, ?string $fraudStatus = null, ?string $transactionId = null): Payment
    {
        $target = $this->targetStatus($transactionStatus, $fraudStatus);
        $eventId = hash('sha256', implode('|', ['reconcile', (string) $order->getKey(), $transactionStatus, (string) $fraudStatus, (string) $transactionId]));

        /** @var array{0: Payment, 1: string|null} $outcome */
        $outcome = DB::transaction(function () use ($order, $target, $eventId, $transactionStatus, $fraudStatus, $transactionId): array {
            $locked = Order::query()->lockForUpdate()->find($order->getKey());

            if ($locked === null) {
                throw InvalidMidtransNotification::unknownOrder((string) $order->getKey());
            }

            $payment = Payment::query()->where('order_id', $locked->getKey())->lockForUpdate()->first();

            if ($payment === null) {
                throw InvalidMidtransNotification::missingPayment((string) $locked->order_number);
            }

            if ($payment->amount !== $locked->total) {
                throw InvalidMidtransNotification::amountMismatch($locked->total, $payment->amount);
            }

            if (PaymentEvent::query()->where('event_id', $eventId)->exists()) {
                return [$payment->refresh(), null];
            }

            if ($transactionId !== null && $transactionId !== '') {
                $payment->forceFill(['gateway_transaction_id' => $transactionId]);
            }

            PaymentEvent::query()->create([
                'payment_id' => $payment->getKey(),
                'event_id' => $eventId,
                'status' => $target->value,
                'payload' => [
                    'source' => 'reconcile',
                    'transaction_status' => $transactionStatus,
                    'fraud_status' => $fraudStatus,
                    'transaction_id' => $transactionId,
                ],
                'received_at' => now(),
            ]);

            $notification = $this->applyIfChanged($locked, $payment, $target);

            return [$payment->refresh(), $notification];
        });

        if ($outcome[1] !== null) {
            SendOrderNotification::dispatch($outcome[0]->order_id, $outcome[1]);
        }

        return $outcome[0];
    }

    private function apply(Order $order, Payment $payment, PaymentStatus $target): void
    {
        $payment->forceFill(['status' => $target->value]);
        $payment->save();
        $order->forceFill(['payment_status' => $target->value]);
        $order->save();
        $orderStatus = OrderStatus::from((string) $order->getRawOriginal('status'));

        if ($target === PaymentStatus::Paid && $orderStatus === OrderStatus::PendingPayment) {
            $this->orders->transition($order, OrderStatus::Paid);
            $this->confirmReservations($order);
            // Email pengiriman dijadwalkan oleh fulfillment workflow.
        } elseif (in_array($target, self::CANCELLING_STATUSES, true) && $orderStatus === OrderStatus::PendingPayment) {
            $this->orders->transition($order, OrderStatus::Cancelled);
            $this->releaseReservations($order);
        } elseif ($target === PaymentStatus::Refunded && $this->orders->canTransition($orderStatus, OrderStatus::Refunded)) {
            $this->orders->transition($order, OrderStatus::Refunded);
        }
    }

    private function confirmReservations(Order $order): void
    {
        foreach ($order->reservations()->get() as $reservation) {
            try {
                $this->reservations->confirm($reservation);
            } catch (InventoryReservationException $exception) {
                // Paid after the hold expired: stock is already back in the pool and needs manual handling.
                Log::warning('Midtrans paid an order whose reservation could not be confirmed.', [
                    'order_id' => $order->getKey(),
                    'reservation_id' => $reservation->getKey(),
                    'reason' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function releaseReservations(Order $order): void
    {
        foreach ($order->reservations()->get() as $reservation) {
            try {
                $this->reservations->release($reservation);
            } catch (InventoryReservationException $exception) {
                Log::warning('Could not release a reservation after a failed payment.', [
                    'order_id' => $order->getKey(),
                    'reservation_id' => $reservation->getKey(),
                    'reason' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function targetStatus(string $transactionStatus, mixed $fraudStatus): PaymentStatus
    {
        return match ($transactionStatus) {
            'settlement' => PaymentStatus::Paid,
            'capture' => match ($fraudStatus) {
                'challenge' => PaymentStatus::Pending,
                'deny' => PaymentStatus::Denied,
                default => PaymentStatus::Paid,
            },
            'pending' => PaymentStatus::Pending,
            'deny' => PaymentStatus::Denied,
            'cancel' => PaymentStatus::Cancelled,
            'expire' => PaymentStatus::Expired,
            'failure' => PaymentStatus::Failed,
            'refund' => PaymentStatus::Refunded,
            'partial_refund' => PaymentStatus::PartiallyRefunded,
            default => throw InvalidMidtransNotification::unsupportedStatus($transactionStatus),
        };
    }

    /** Midtrans sends "469000.00"; fractional rupiah cannot be represented and is rejected. */
    private function rupiah(string $grossAmount): int
    {
        if (preg_match('/^(0|[1-9]\d{0,15})(?:\.0{1,2})?$/', $grossAmount) !== 1) {
            throw InvalidMidtransNotification::invalidAmount($grossAmount);
        }

        return (int) explode('.', $grossAmount)[0];
    }

    private function string(array $payload, string $field): string
    {
        $value = $payload[$field] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw InvalidMidtransNotification::malformedPayload($field);
        }

        return $value;
    }

    /**
     * Metadata worth keeping for reconciliation; secrets and card data are dropped.
     */
    private function sanitize(array $payload): array
    {
        $allowed = array_flip(self::PAYLOAD_FIELDS);

        return array_filter($payload, fn ($key) => isset($allowed[$key]), ARRAY_FILTER_USE_KEY);
    }

    private function applyIfChanged(Order $order, Payment $payment, PaymentStatus $target): ?string
    {
        $current = PaymentStatus::from((string) $payment->getRawOriginal('status'));

        if ($current === $target || ($current === PaymentStatus::Paid && $target === PaymentStatus::Pending)) {
            return null;
        }

        $this->apply($order, $payment, $target);

        return $target === PaymentStatus::Paid ? 'payment.paid' : null;
    }

    /**
     * Notifications arrive per gateway attempt, so the attempt id is the primary key.
     * Orders without a stored attempt id (legacy rows) still resolve by order number.
     *
     * @return array{0: Order, 1: Payment}
     */
    private function lockOrderAndPayment(string $orderId): array
    {
        $payment = Payment::query()->where('gateway_order_id', $orderId)->lockForUpdate()->first();

        $order = $payment === null
            ? $this->lockOrder($orderId)
            : Order::query()->lockForUpdate()->find($payment->order_id);

        if ($order === null) {
            throw InvalidMidtransNotification::unknownOrder($orderId);
        }

        $payment ??= Payment::query()->where('order_id', $order->getKey())->lockForUpdate()->first();

        if ($payment === null) {
            throw InvalidMidtransNotification::missingPayment($orderId);
        }

        return [$order, $payment];
    }

    private function lockOrder(string $orderId): Order
    {
        $order = Order::query()->where('midtrans_order_id', $orderId)->lockForUpdate()->first()
            ?? Order::query()->where('order_number', $orderId)->lockForUpdate()->first();

        if ($order === null) {
            throw InvalidMidtransNotification::unknownOrder($orderId);
        }

        return $order;
    }
}
