<?php

namespace App\Services\Payments;

final class MidtransSignatureVerifier
{
    /**
     * Midtrans signs notifications as sha512(order_id + status_code + gross_amount + server_key).
     *
     * @param  array<string, mixed>  $payload
     */
    public function isValid(array $payload): bool
    {
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signature = $payload['signature_key'] ?? null;
        $serverKey = (string) config('midtrans.server_key');

        if (! is_string($orderId) || ! is_string($statusCode) || ! is_string($grossAmount) || ! is_string($signature)) {
            return false;
        }

        if ($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signature);
    }
}
