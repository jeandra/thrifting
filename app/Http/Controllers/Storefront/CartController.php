<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\ProductUnavailableException;
use App\Http\Requests\Storefront\AddToCartRequest;
use App\Http\Requests\Storefront\UpdateCartRequest;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        return view('storefront.cart.index', [
            'lines' => $this->cart->lines(),
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $product = Product::find($request->validated('product_id'));

        if ($product === null) {
            return back()->with('error', 'Produk tidak tersedia.');
        }

        try {
            $this->cart->add($product, $request->validated('quantity'));
        } catch (ProductUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(UpdateCartRequest $request, int $product): RedirectResponse
    {
        try {
            $this->cart->update(Product::findOrFail($product), $request->validated('quantity'));
        } catch (ProductUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Keranjang diperbarui.');
    }

    public function destroy(int $product): RedirectResponse
    {
        Product::withTrashed()->findOrFail($product);

        $this->cart->remove($product);

        return back()->with('status', 'Produk dihapus dari keranjang.');
    }
}
