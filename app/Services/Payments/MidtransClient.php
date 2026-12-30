<?php

namespace App\Services\Payments;

use App\Exceptions\CreateMidtransTransactionException;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

final class MidtransClient implements MidtransClientInterface
{
    public function __construct()
    {
        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    /** @param array<string, mixed> $params */
    public function getSnapToken(array $params): string
    {
        try {
            return Snap::getSnapToken($params);
        } catch (\Exception $exception) {
            // The library's message can name configuration details; keep it in the log, not in the response.
            Log::warning('Midtrans Snap token request failed.', ['reason' => $exception->getMessage()]);

            throw new CreateMidtransTransactionException('Midtrans rejected the payment request.', 0, $exception);
        }
    }

    /** @return array<string, mixed> */
    public function getTransactionStatus(string $orderId): array
    {
        try {
            return (array) Transaction::status($orderId);
        } catch (\Exception $exception) {
            Log::warning('Midtrans status lookup failed.', ['gateway_order_id' => $orderId, 'reason' => $exception->getMessage()]);

            throw new CreateMidtransTransactionException('Midtrans status lookup failed.', 0, $exception);
        }
    }
}
