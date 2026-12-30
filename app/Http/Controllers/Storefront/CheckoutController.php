<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Checkout\CreateOrder;
use App\Actions\Payments\CreateMidtransTransaction;
use App\Data\CartLine;
use App\Enums\OrderStatus;
use App\Exceptions\CreateOrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(Request $request): View|RedirectResponse
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        if ($lines->contains(fn (CartLine $line): bool => ! $line->isAvailable())) {
            return redirect()->route('cart.index')->with('error', 'Ada produk yang sudah tidak tersedia. Perbarui keranjang sebelum checkout.');
        }

        $subtotal = $lines->sum(fn (CartLine $line): int => $line->lineTotal());
        $shippingCost = $this->shippingCost();

        return view('storefront.checkout.index', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'shippingCost' => $shippingCost,
            'total' => $subtotal + $shippingCost,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function store(
        CheckoutRequest $request,
        CreateOrder $createOrder,
        CreateMidtransTransaction $createTransaction,
    ): RedirectResponse {
        $user = $request->user();
        $lines = $this->cart->lines();

        if ($lines->isEmpty() || $lines->contains(fn (CartLine $line): bool => ! $line->isAvailable())) {
            return redirect()->route('cart.index')->with('error', 'Keranjang berubah. Periksa kembali sebelum checkout.');
        }

        $address = $user->addresses()->findOrFail((int) $request->validated('address_id'));

        try {
            $order = $createOrder->execute($user, $address, $lines, $this->shippingCost());
        } catch (CreateOrderException $exception) {
            return redirect()->route('cart.index')->with('error', $exception->getMessage());
        }

        // Stock is held by the order now; the cart must not be able to create another one.
        $this->cart->clear();

        try {
            $createTransaction->execute($order);
        } catch (RuntimeException) {
            return redirect()
                ->route('checkout.pay', $order)
                ->with('error', 'Pesanan dibuat, tetapi pembayaran belum bisa dimulai. Coba lagi dari halaman ini.');
        }

        return redirect()->route('checkout.pay', $order);
    }

    public function pay(Request $request, Order $order, CreateMidtransTransaction $createTransaction): View|RedirectResponse
    {
        $this->authorize('view', $order);

        if ($order->getRawOriginal('status') !== OrderStatus::PendingPayment->value) {
            return redirect()->route('checkout.success', $order);
        }

        $error = $request->session()->get('error');
        $token = null;

        try {
            $token = (string) $createTransaction->execute($order)->getRawOriginal('snap_token');
        } catch (RuntimeException) {
            $error ??= 'Pembayaran belum bisa dimulai. Coba lagi beberapa saat.';
        }

        return view('storefront.checkout.pay', [
            'order' => $order,
            'token' => $token,
            'error' => $error,
            'snapScriptUrl' => $this->snapScriptUrl(),
            'clientKey' => (string) config('midtrans.client_key'),
        ]);
    }

    /**
     * Midtrans rejects a gateway order id that was already used, so a retry opens a fresh attempt.
     */
    public function retry(Order $order, CreateMidtransTransaction $createTransaction): RedirectResponse
    {
        $this->authorize('view', $order);

        try {
            $createTransaction->retry($order);
        } catch (RuntimeException) {
            return redirect()
                ->route('checkout.pay', $order)
                ->with('error', 'Kode pembayaran baru belum bisa dibuat. Coba lagi beberapa saat.');
        }

        return redirect()->route('checkout.pay', $order);
    }

    public function success(Order $order): View
    {
        $this->authorize('view', $order);

        $order->loadMissing(['items', 'shippingAddress', 'payment']);

        return view('storefront.checkout.success', [
            'order' => $order,
        ]);
    }

    private function shippingCost(): int
    {
        return max(0, (int) config('store.shipping_cost'));
    }

    private function snapScriptUrl(): string
    {
        return config('midtrans.is_production') === true
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }
}
