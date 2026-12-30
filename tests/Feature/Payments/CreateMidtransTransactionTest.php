<?php

namespace Tests\Feature\Payments;

use App\Actions\Checkout\CreateOrder;
use App\Actions\Payments\CreateMidtransTransaction;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CreateMidtransTransactionException;
use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use RuntimeException;
use Tests\Support\FakeMidtransClient;
use Tests\TestCase;

class CreateMidtransTransactionTest extends TestCase
{
    use RefreshDatabase;

    private FakeMidtransClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new FakeMidtransClient;
        $this->app->instance(MidtransClientInterface::class, $this->client);
    }

    public function test_it_creates_a_pending_payment_and_stores_the_snap_token(): void
    {
        [$order] = $this->awaitingOrder();

        $payment = app(CreateMidtransTransaction::class)->execute($order);

        $this->assertSame('snap-token-1', $payment->getRawOriginal('snap_token'));
        $this->assertSame($order->order_number, $payment->gateway_order_id);
        $this->assertSame($order->total, $payment->amount);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'midtrans_order_id' => $order->order_number,
        ]);
    }

    public function test_it_sends_items_shipping_and_customer_details_to_midtrans(): void
    {
        [$order, $user] = $this->awaitingOrder(shippingCost: 25000);

        app(CreateMidtransTransaction::class)->execute($order);

        $params = $this->client->calls[0];

        $this->assertSame($order->order_number, $params['transaction_details']['order_id']);
        $this->assertSame($order->total, $params['transaction_details']['gross_amount']);
        $this->assertSame($order->total, $this->sumItems($params['item_details']));
        $this->assertCount(2, $params['item_details'], 'One product line plus the shipping line.');
        $this->assertSame('shipping', $params['item_details'][1]['id']);
        $this->assertSame(25000, $params['item_details'][1]['price']);
        $this->assertSame($user->email, $params['customer_details']['email']);
        $this->assertSame('081234567890', $params['customer_details']['phone']);
        $this->assertSame('Jl. Mawar 1', $params['customer_details']['shipping_address']['address']);
        $this->assertSame('Bandung', $params['customer_details']['shipping_address']['city']);
        $this->assertSame('IDN', $params['customer_details']['shipping_address']['country_code']);
    }

    public function test_it_reuses_the_stored_token_instead_of_opening_a_second_transaction(): void
    {
        [$order] = $this->awaitingOrder();
        $action = app(CreateMidtransTransaction::class);

        $first = $action->execute($order);
        $second = $action->execute($order->fresh());

        $this->assertSame($first->getKey(), $second->getKey());
        $this->assertSame('snap-token-1', $second->getRawOriginal('snap_token'));
        $this->assertCount(1, $this->client->calls);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_it_reuses_an_existing_payment_row_instead_of_creating_another(): void
    {
        [$order] = $this->awaitingOrder();
        $existing = Payment::query()->create([
            'order_id' => $order->getKey(),
            'gateway_order_id' => $order->order_number,
            'amount' => $order->total,
        ]);

        $payment = app(CreateMidtransTransaction::class)->execute($order);

        $this->assertSame($existing->getKey(), $payment->getKey());
        $this->assertSame('snap-token-1', $payment->getRawOriginal('snap_token'));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_it_rejects_orders_that_are_not_awaiting_payment(): void
    {
        [$order] = $this->awaitingOrder();
        $order->forceFill(['status' => OrderStatus::Paid->value])->save();

        try {
            app(CreateMidtransTransaction::class)->execute($order->fresh());
            $this->fail('Expected the action to reject a paid order.');
        } catch (CreateMidtransTransactionException $exception) {
            $this->assertSame('Only orders awaiting payment can be sent to Midtrans.', $exception->getMessage());
        }

        $this->assertCount(0, $this->client->calls);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_a_gateway_failure_leaves_the_payment_retryable(): void
    {
        [$order] = $this->awaitingOrder();
        $this->client->failure = new RuntimeException('Snap is unavailable.');

        try {
            app(CreateMidtransTransaction::class)->execute($order);
            $this->fail('Expected the gateway failure to surface.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Snap is unavailable.', $exception->getMessage());
        }

        $payment = Payment::query()->firstOrFail();
        $this->assertNull($payment->getRawOriginal('snap_token'));

        $this->client->failure = null;
        $retried = app(CreateMidtransTransaction::class)->execute($order->fresh());

        $this->assertSame($payment->getKey(), $retried->getKey());
        $this->assertSame('snap-token-1', $retried->getRawOriginal('snap_token'));
    }

    /**
     * @return array{0: Order, 1: User}
     */
    private function awaitingOrder(int $shippingCost = 0): array
    {
        $user = User::factory()->create(['email' => 'pembeli@example.test']);
        $address = Address::factory()->for($user)->create([
            'recipient_name' => 'Siti Pembeli',
            'phone' => '081234567890',
            'line1' => 'Jl. Mawar 1',
            'city' => 'Bandung',
        ]);
        $product = Product::factory()->create(['name' => 'Jaket Denim', 'price' => 469000, 'quantity' => 1]);

        $order = app(CreateOrder::class)->execute(
            $user,
            $address,
            new Collection([new CartLine($product->getKey(), $product, 1)]),
            $shippingCost,
        );

        return [$order->refresh(), $user];
    }

    /**
     * @param  list<array{price: int, quantity: int}>  $items
     */
    private function sumItems(array $items): int
    {
        return array_sum(array_map(fn (array $item): int => $item['price'] * $item['quantity'], $items));
    }
}
