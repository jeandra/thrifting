<x-layouts.admin title="Dashboard">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Dashboard</h1>
            <p class="mt-1 text-sm text-neutral-600">Ringkasan operasional toko.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
            Lihat pesanan
        </a>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-white to-violet-100 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-sm font-medium text-indigo-900/70">Penjualan terbayar</dt>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-indigo-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12V7.5A2.25 2.25 0 0018.75 5.25H5.25A2.25 2.25 0 003 7.5v9A2.25 2.25 0 005.25 18.75h5.25M3 9.75h18M15.75 15h4.5v3.75h-4.5z" />
                    </svg>
                </span>
            </div>
            <dd class="mt-4 text-2xl font-semibold tracking-tight text-neutral-900"><x-price :amount="$sales" /></dd>
            <p class="mt-1 text-xs text-indigo-900/60">Total transaksi terbayar</p>
        </div>

        <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 via-white to-blue-100 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-sm font-medium text-sky-900/70">Pesanan dibayar</dt>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-sky-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <dd class="mt-4 text-2xl font-semibold tracking-tight text-neutral-900">{{ $paidOrders }}</dd>
            <p class="mt-1 text-xs text-sky-900/60">Pembayaran terkonfirmasi</p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-teal-100 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-sm font-medium text-emerald-900/70">Menunggu pembayaran</dt>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <dd class="mt-4 text-2xl font-semibold tracking-tight text-neutral-900">{{ $pendingPayments }}</dd>
            <p class="mt-1 text-xs text-emerald-900/60">Belum diselesaikan</p>
        </div>

        <div class="rounded-2xl border border-lime-200 bg-gradient-to-br from-lime-50 via-white to-green-100 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-sm font-medium text-lime-900/70">Stok menipis (≤ 1)</dt>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-lime-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9.303 3.376c.866 1.5-.217 3.374-1.948 3.374H4.645c-1.73 0-2.813-1.874-1.948-3.374l7.052-12.21c.866-1.5 3.031-1.5 3.897 0l7.657 13.21zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </span>
            </div>
            <dd class="mt-4 text-2xl font-semibold tracking-tight text-neutral-900">{{ $lowStock }}</dd>
            <p class="mt-1 text-xs text-lime-900/60">Produk published perlu restock</p>
        </div>
    </dl>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section aria-labelledby="recent-orders-heading" class="rounded-2xl border border-neutral-200/70 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="recent-orders-heading" class="text-lg font-semibold tracking-tight">Pesanan terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Semua pesanan</a>
            </div>

            @if ($recentOrders->isEmpty())
                <p class="mt-4 rounded-xl border border-dashed border-neutral-200 bg-neutral-50 p-4 text-sm text-neutral-600">Belum ada pesanan.</p>
            @else
                <ul class="mt-4 divide-y divide-neutral-100">
                    @foreach ($recentOrders as $order)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm first:pt-0 last:pb-0">
                            <span>
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-neutral-900 hover:text-indigo-700 hover:underline">{{ $order->order_number }}</a>
                                <span class="block text-xs text-neutral-500">{{ $order->user?->email }} · {{ $order->created_at?->format('d/m/Y H:i') }}</span>
                            </span>
                            <span class="text-right">
                                <x-price :amount="$order->total" class="font-semibold" />
                                <span class="block text-xs text-neutral-500">{{ $order->status->label() }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="low-stock-heading" class="rounded-2xl border border-neutral-200/70 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="low-stock-heading" class="text-lg font-semibold tracking-tight">Stok menipis</h2>
                <a href="{{ route('admin.products.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Semua produk</a>
            </div>

            @if ($lowStockProducts->isEmpty())
                <p class="mt-4 rounded-xl border border-dashed border-neutral-200 bg-neutral-50 p-4 text-sm text-neutral-600">Tidak ada produk published dengan stok ≤ 1.</p>
            @else
                <ul class="mt-4 divide-y divide-neutral-100">
                    @foreach ($lowStockProducts as $product)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm first:pt-0 last:pb-0">
                            <span>
                                <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-neutral-900 hover:text-indigo-700 hover:underline">{{ $product->name }}</a>
                                <span class="block text-xs text-neutral-500">{{ $product->size_label ?: '—' }} · {{ $product->condition->label() }}</span>
                            </span>
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-amber-100 text-amber-800' => $product->quantity > 0,
                                'bg-neutral-100 text-neutral-600' => $product->quantity <= 0,
                            ])>
                                {{ $product->quantity > 0 ? 'Sisa '.$product->quantity : 'Sold out' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
