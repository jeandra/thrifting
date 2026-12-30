<?php

namespace Tests\Feature\Checkout;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\FakeMidtransClient;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private const SHIPPING = 25000;

    private FakeMidtransClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new FakeMidtransClient;
        $this->app->instance(MidtransClientInterface::class, $this->client);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/checkout')->assertRedirect('/login');
        $this->post('/checkout', [])->assertRedirect('/login');
    }

    public function test_empty_cart_is_sent_back_to_the_cart(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_unavailable_product_blocks_checkout(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->soldOut()->create();

        $this->actingAs($user)
            ->withSession(['cart' => [$product->getKey() => 1]])
            ->get('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_shows_cart_total_and_addresses(): void
    {
        [$user, $address] = $this->buyer();
        $product = Product::factory()->create(['name' => 'Jaket Denim', 'price' => 469000]);

        $this->actingAs($user)
            ->withSession(['cart' => [$product->getKey() => 1]])
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Jaket Denim')
            ->assertSee('Ongkos kirim')
            ->assertSee('Rp 469.000')
            ->assertSee('Rp 494.000')
            ->assertSee($address->recipient_name)
            ->assertSee('Buat pesanan dan bayar');
    }

    public function test_checkout_creates_order_reserves_stock_and_clears_the_cart(): void
    {
        [$user, $address] = $this->buyer();
        $product = Product::factory()->create(['name' => 'Jaket Denim', 'price' => 469000, 'quantity' => 1]);

        $response = $this->actingAs($user)
            ->withSession(['cart' => [$product->getKey() => 1]])
            ->post('/checkout', ['address_id' => $address->getKey()]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('checkout.pay', $order));

        $this->assertSame(469000, $order->subtotal);
        $this->assertSame(self::SHIPPING, $order->shipping_cost);
        $this->assertSame(494000, $order->total);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertDatabaseHas('inventory_reservations', [
            'order_id' => $order->getKey(),
            'product_id' => $product->getKey(),
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->getKey(),
            'gateway_order_id' => $order->order_number,
            'snap_token' => 'snap-token-1',
            'amount' => 494000,
        ]);
        $this->actingAs($user)->get('/cart')->assertSee('Keranjang masih kosong.');
    }

    public function test_another_users_address_is_rejected(): void
    {
        [$user] = $this->buyer();
        $strangerAddress = Address::factory()->for(User::factory()->create())->create();
        $product = Product::factory()->create(['price' => 100000]);

        $this->actingAs($user)
            ->withSession(['cart' => [$product->getKey() => 1]])
            ->post('/checkout', ['address_id' => $strangerAddress->getKey()])
            ->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_payment_page_renders_the_snap_token(): void
    {
        [$user, $order] = $this->pendingOrder();

        $this->actingAs($user)->get(route('checkout.pay', $order))
            ->assertOk()
            ->assertSee('Buka pembayaran')
            ->assertSee('snap-token-1')
            ->assertSee($order->order_number);
    }

    public function test_payment_page_is_forbidden_for_another_user(): void
    {
        [, $order] = $this->pendingOrder();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('checkout.pay', $order))->assertForbidden();
        $this->actingAs($stranger)->get(route('checkout.success', $order))->assertForbidden();
    }

    public function test_success_page_shows_status_and_totals(): void
    {
        [$user, $order] = $this->pendingOrder();

        $this->actingAs($user)->get(route('checkout.success', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Rp 494.000');
    }

    public function test_paid_order_is_moved_away_from_the_payment_page(): void
    {
        [$user, $order] = $this->pendingOrder();
        $order->forceFill(['status' => OrderStatus::Paid->value])->save();

        $this->actingAs($user)->get(route('checkout.pay', $order->fresh()))
            ->assertRedirect(route('checkout.success', $order));
    }

    public function test_gateway_failure_keeps_the_order_and_the_payment_retryable(): void
    {
        [$user, $address] = $this->buyer();
        $product = Product::factory()->create(['price' => 469000]);
        $this->client->failure = new RuntimeException('Snap is unavailable.');

        $this->actingAs($user)
            ->withSession(['cart' => [$product->getKey() => 1]])
            ->post('/checkout', ['address_id' => $address->getKey()])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseHas('payments', ['order_id' => $order->getKey(), 'snap_token' => null]);

        $this->client->failure = null;

        $this->actingAs($user)->get(route('checkout.pay', $order))
            ->assertOk()
            ->assertSee('snap-token-1');
    }

    /**
     * @return array{0: User, 1: Address}
     */
    private function buyer(): array
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->create([
            'recipient_name' => 'Siti Pembeli',
            'is_default' => true,
        ]);

        return [$user, $address];
    }

    /**
     * @return array{0: User, 1: Order}
     */
    private function pendingOrder(): array
    {
        [$user, $address] = $this->buyer();
        $product = Product::factory()->create(['price' => 469000]);

        $this->actingAs($user)
            ->withSession(['cart' => [$product->getKey() => 1]])
            ->post('/checkout', ['address_id' => $address->getKey()]);

        return [$user, Order::query()->firstOrFail()];
    }
}
