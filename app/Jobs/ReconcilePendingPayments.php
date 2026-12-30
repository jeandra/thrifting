<?php

namespace App\Jobs;

use App\Actions\Payments\HandleMidtransNotification;
use App\Enums\OrderStatus;
use App\Exceptions\CreateMidtransTransactionException;
use App\Exceptions\InvalidMidtransNotification;
use App\Models\Order;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ReconcilePendingPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public function __construct(private readonly int $minimumAgeMinutes = 15) {}

    public function handle(HandleMidtransNotification $notifications, MidtransClientInterface $client): void
    {
        $cutoff = now()->subMinutes($this->minimumAgeMinutes);

        Order::query()
            ->where('status', OrderStatus::PendingPayment->value)
            ->where('created_at', '<=', $cutoff)
            ->whereHas('payment', fn ($query) => $query->whereNotNull('snap_token'))
            ->with('payment')
            ->chunkById(50, function ($orders) use ($notifications, $client): void {
                foreach ($orders as $order) {
                    $payment = $order->payment;

                    if ($payment === null) {
                        continue;
                    }

                    try {
                        $status = $client->getTransactionStatus((string) $payment->gateway_order_id);
                    } catch (CreateMidtransTransactionException $exception) {
                        // Gateway unreachable: the next run retries.
                        Log::warning('Payment status lookup failed during reconciliation.', [
                            'order_id' => $order->getKey(),
                            'reason' => $exception->getMessage(),
                        ]);

                        continue;
                    }

                    $transactionStatus = $status['transaction_status'] ?? null;

                    if (! is_string($transactionStatus) || $transactionStatus === '') {
                        continue;
                    }

                    try {
                        $notifications->recordStatus(
                            $order,
                            $transactionStatus,
                            is_string($status['fraud_status'] ?? null) ? $status['fraud_status'] : null,
                            is_string($status['transaction_id'] ?? null) ? $status['transaction_id'] : null,
                        );
                    } catch (InvalidMidtransNotification $exception) {
                        Log::warning('Reconciliation could not apply a gateway status.', [
                            'order_id' => $order->getKey(),
                            'reason' => $exception->getMessage(),
                        ]);
                    }
                }
            });
    }
}
