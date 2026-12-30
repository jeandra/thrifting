<?php

namespace Tests\Feature\Cart;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_page_shows_empty_state(): void
    {
        $this->get('/cart')->assertOk()->assertSee('Keranjang masih kosong');
    }

    public function test_guest_can_add_update_and_remove_item(): void
    {
        $product = Product::factory()->limited(3)->create(['name' => 'Jaket Denim', 'price' => 120000]);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect()->assertSessionHas('status', 'Produk ditambahkan ke keranjang.');

        $this->get('/cart')->assertOk()
            ->assertSee('Jaket Denim')
            ->assertSee('Rp 240.000')
            ->assertSee('Lanjut ke checkout');

        $this->patch("/cart/items/{$product->id}", ['quantity' => 3])->assertRedirect();
        $this->get('/cart')->assertSee('Rp 360.000');

        $this->delete("/cart/items/{$product->id}")->assertRedirect();
        $this->get('/cart')->assertSee('Keranjang masih kosong');
    }

    public function test_adding_unavailable_item_or_exceeding_stock_is_rejected_with_message(): void
    {
        $oneOfOne = Product::factory()->oneOfOne()->create();
        $this->post('/cart/items', ['product_id' => $oneOfOne->id, 'quantity' => 1])->assertRedirect();

        $this->post('/cart/items', ['product_id' => $oneOfOne->id, 'quantity' => 1])
            ->assertSessionHas('error', 'Stok tidak mencukupi.');
        $this->get('/cart')->assertSee('Rp '.number_format($oneOfOne->price, 0, ',', '.'));

        $soldOut = Product::factory()->soldOut()->create();
        $this->post('/cart/items', ['product_id' => $soldOut->id, 'quantity' => 1])
            ->assertSessionHas('error', 'Produk tidak tersedia.');
    }

    public function test_cart_rejects_tampered_quantity_and_non_numeric_product(): void
    {
        $product = Product::factory()->create();

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 99])->assertSessionHasErrors('quantity');
        $this->post('/cart/items', ['product_id' => 'abc', 'quantity' => 1])->assertSessionHasErrors('product_id');
        $this->patch('/cart/items/999999', ['quantity' => 1])->assertNotFound();
    }

    public function test_cart_survives_login_and_stale_line_is_marked_in_ui(): void
    {
        $product = Product::factory()->create(['name' => 'Kemeja Flanel', 'price' => 90000]);
        $user = User::factory()->create();

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/account');

        $this->get('/cart')->assertOk()->assertSee('Kemeja Flanel');

        $product->update(['quantity' => 0]);
        $this->get('/cart')->assertOk()->assertSee('Stok habis')->assertSee('Rp 0');
    }
}
