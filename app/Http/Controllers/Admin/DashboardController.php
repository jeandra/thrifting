<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $sales = (int) Order::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->sum('total');

        $paidOrders = Order::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->count();

        $pendingPayments = Order::query()
            ->where('status', OrderStatus::PendingPayment->value)
            ->count();

        // One-of-one stock is always 0 or 1, so "low stock" means the last unit is still unsold.
        $lowStock = Product::query()
            ->where('is_published', true)
            ->where('quantity', '<=', 1)
            ->count();

        $recentOrders = Order::query()
            ->with('user')
            ->latest('id')
            ->limit(6)
            ->get();

        $lowStockProducts = Product::query()
            ->where('is_published', true)
            ->where('quantity', '<=', 1)
            ->orderBy('quantity')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'sales' => $sales,
            'paidOrders' => $paidOrders,
            'pendingPayments' => $pendingPayments,
            'lowStock' => $lowStock,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
