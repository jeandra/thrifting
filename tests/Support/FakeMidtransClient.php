<?php

namespace Tests\Support;

use App\Services\Payments\MidtransClientInterface;
use RuntimeException;

final class FakeMidtransClient implements MidtransClientInterface
{
    /** @var list<array<string, mixed>> */
    public array $calls = [];

    /** @var array<string, array<string, mixed>> */
    public array $statuses = [];

    public int $statusCalls = 0;

    public string $token = 'snap-token-1';

    public ?RuntimeException $failure = null;

    public ?RuntimeException $statusFailure = null;

    /** @param array<string, mixed> $params */
    public function getSnapToken(array $params): string
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        $this->calls[] = $params;

        return $this->token;
    }

    /** @return array<string, mixed> */
    public function getTransactionStatus(string $orderId): array
    {
        $this->statusCalls++;

        if ($this->statusFailure !== null) {
            throw $this->statusFailure;
        }

        return $this->statuses[$orderId] ?? ['transaction_status' => 'pending'];
    }
}
