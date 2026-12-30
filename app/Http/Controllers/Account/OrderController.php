<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $orders = $request->user()->orders()
            ->withCount('items')
            ->latest('id')
            ->paginate(10);

        return view('account.orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->loadMissing(['items', 'shippingAddress', 'payment']);

        return view('account.orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Printable invoice rendered from the stored order snapshot; no extra copy is persisted.
     */
    public function invoice(Order $order): View
    {
        $this->authorize('view', $order);

        $order->loadMissing(['items', 'shippingAddress']);

        return view('account.orders.invoice', [
            'order' => $order,
        ]);
    }
}
