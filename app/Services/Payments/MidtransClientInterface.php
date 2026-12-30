<?php

namespace App\Services\Payments;

interface MidtransClientInterface
{
    /** @param array<string, mixed> $params */
    public function getSnapToken(array $params): string;

    /** @return array<string, mixed> */
    public function getTransactionStatus(string $orderId): array;
}
