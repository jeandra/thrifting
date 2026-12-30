<?php

namespace Tests\Feature\Account;

use App\Actions\Checkout\CreateOrder;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $order = $this->orderFor(User::factory()->create())[0];

        $this->get('/account/orders')->assertRedirect('/login');
        $this->get('/account/orders/'.$order->getKey())->assertRedirect('/login');
        $this->get('/account/orders/'.$order->getKey().'/invoice')->assertRedirect('/login');
    }

    public function test_history_lists_only_the_customers_own_orders(): void
    {
        [$mine, , $user] = $this->orderFor(User::factory()->create());
        [$theirs] = $this->orderFor(User::factory()->create());

        $this->actingAs($user)->get('/account/orders')
            ->assertOk()
            ->assertSee($mine->order_number)
            ->assertDontSee($theirs->order_number);
    }

    public function test_history_shows_an_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/account/orders')
            ->assertOk()
            ->assertSee('Belum ada pesanan.');
    }

    public function test_customer_can_open_their_own_order_with_status_items_and_address(): void
    {
        [$order, , $user] = $this->orderFor(User::factory()->create(), shippingCost: 25000);

        $this->actingAs($user)->get('/account/orders/'.$order->getKey())
            ->assertOk()
            ->assertSee('noindex,nofollow')
            ->assertSee($order->order_number)
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Jaket Denim')
            ->assertSee('Siti Pembeli')
            ->assertSee('Jl. Mawar 1')
            ->assertSee('Rp 469.000')
            ->assertSee('Rp 494.000')
            ->assertSee('Invoice')
            ->assertSee('Lanjutkan pembayaran');
    }

    public function test_tracking_is_shown_once_the_package_is_shipped(): void
    {
        [$order, , $user] = $this->orderFor(User::factory()->create());
        $order->forceFill([
            'status' => OrderStatus::Shipped->value,
            'payment_status' => 'paid',
            'shipping_carrier' => 'JNE REG',
            'tracking_number' => 'JNE123456789',
            'shipped_at' => now(),
        ])->save();

        $this->actingAs($user)->get('/account/orders/'.$order->getKey())
            ->assertOk()
            ->assertSee('Dikirim')
            ->assertSee('JNE REG')
            ->assertSee('JNE123456789')
            ->assertDontSee('Nomor resi muncul di sini');
    }

    public function test_a_pending_order_explains_when_tracking_appears(): void
    {
        [$order, , $user] = $this->orderFor(User::factory()->create());

        $this->actingAs($user)->get('/account/orders/'.$order->getKey())
            ->assertOk()
            ->assertSee('Nomor resi muncul di sini')
            ->assertDontSee('Nomor resi</dt>', false);
    }

    public function test_another_customer_cannot_open_the_order_or_its_invoice(): void
    {
        [$order] = $this->orderFor(User::factory()->create());
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get('/account/orders/'.$order->getKey())->assertForbidden();
        $this->actingAs($stranger)->get('/account/orders/'.$order->getKey().'/invoice')->assertForbidden();
    }

    public function test_invoice_shows_number_line_items_and_totals(): void
    {
        [$order, , $user] = $this->orderFor(User::factory()->create(), shippingCost: 25000);

        $this->actingAs($user)->get('/account/orders/'.$order->getKey().'/invoice')
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee('INV-'.$order->order_number)
            ->assertSee('Jaket Denim')
            ->assertSee('Siti Pembeli')
            ->assertSee('Rp 469.000')
            ->assertSee('Rp 25.000')
            ->assertSee('Rp 494.000')
            ->assertSee('Cetak invoice');
    }

    /**
     * @return array{0: Order, 1: Product, 2: User}
     */
    private function orderFor(User $user, int $shippingCost = 0): array
    {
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

        return [$order->refresh(), $product, $user];
    }
}
