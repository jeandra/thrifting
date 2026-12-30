<?php

namespace Tests\Feature\Payments;

use App\Exceptions\CreateMidtransTransactionException;
use App\Services\Payments\MidtransClientInterface;
use Tests\TestCase;

class MidtransClientTest extends TestCase
{
    public function test_a_missing_server_key_surfaces_as_a_domain_exception(): void
    {
        config(['midtrans.server_key' => null]);

        try {
            app(MidtransClientInterface::class)->getSnapToken([
                'transaction_details' => ['order_id' => 'ORD-1', 'gross_amount' => 10000],
            ]);
            $this->fail('Expected the client to reject the request without a server key.');
        } catch (CreateMidtransTransactionException $exception) {
            $this->assertSame('Midtrans rejected the payment request.', $exception->getMessage());
        }
    }
}
