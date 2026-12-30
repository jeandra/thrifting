<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidMidtransNotification extends RuntimeException
{
    public static function unknownOrder(string $orderId): self
    {
        return new self("Unknown Midtrans order id [{$orderId}].");
    }

    public static function missingPayment(string $orderId): self
    {
        return new self("Order [{$orderId}] has no payment record.");
    }

    public static function amountMismatch(int $expected, int $received): self
    {
        return new self("Notification amount [{$received}] does not match order total [{$expected}].");
    }

    public static function invalidAmount(string $grossAmount): self
    {
        return new self("Notification gross_amount [{$grossAmount}] is not a whole rupiah value.");
    }

    public static function unsupportedStatus(string $transactionStatus): self
    {
        return new self("Unsupported transaction_status [{$transactionStatus}].");
    }

    public static function malformedPayload(string $field): self
    {
        return new self("Notification is missing a usable [{$field}] field.");
    }
}
