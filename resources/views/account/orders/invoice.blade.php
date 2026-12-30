<x-layouts.account :title="'Invoice '.$order->order_number">
    @php($address = $order->shippingAddress)

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Invoice</h1>
            <p class="mt-1 text-sm text-neutral-600">
                Nomor invoice <span class="font-semibold text-neutral-900">INV-{{ $order->order_number }}</span>
            </p>
            <p class="text-sm text-neutral-600">Tanggal {{ $order->created_at?->format('d/m/Y') }}</p>
        </div>

        <button
            id="print-invoice"
            type="button"
            class="rounded-md border border-neutral-300 px-4 py-2 text-sm hover:border-neutral-900 print:hidden"
        >
            Cetak invoice
        </button>
    </div>

    <div class="mt-8 grid gap-6 text-sm sm:grid-cols-2">
        <div>
            <h2 class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Ditagihkan dan dikirim ke</h2>
            @if ($address)
                <address class="mt-2 not-italic text-neutral-600">
                    <span class="block font-semibold text-neutral-900">{{ $address->recipient_name }}</span>
                    <span class="block">{{ $address->phone }}</span>
                    <span class="block">
                        {{ $address->line1 }}@if ($address->line2), {{ $address->line2 }}@endif,
                        {{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}
                    </span>
                </address>
            @else
                <p class="mt-2 text-neutral-600">Alamat pengiriman tidak tercatat.</p>
            @endif
        </div>

        <div class="sm:text-right">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Penjual</h2>
            <p class="mt-2 font-semibold">{{ config('app.name') }}</p>
            <p class="text-neutral-600">Indonesia</p>
        </div>
    </div>

    <table class="mt-8 w-full text-left text-sm">
        <thead class="border-b border-neutral-300 text-xs uppercase tracking-wide text-neutral-500">
            <tr>
                <th class="py-2 font-semibold">Produk</th>
                <th class="py-2 font-semibold">Ukuran</th>
                <th class="py-2 text-right font-semibold">Harga</th>
                <th class="py-2 text-right font-semibold">Jumlah</th>
                <th class="py-2 text-right font-semibold">Subtotal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-neutral-200">
            @foreach ($order->items as $item)
                <tr>
                    <td class="py-2">{{ $item->product_name }}</td>
                    <td class="py-2">{{ $item->size_label ?: '—' }}</td>
                    <td class="py-2 text-right"><x-price :amount="$item->unit_price" /></td>
                    <td class="py-2 text-right">{{ $item->quantity }}</td>
                    <td class="py-2 text-right"><x-price :amount="$item->line_total" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <dl class="mt-6 ml-auto max-w-xs space-y-2 text-sm">
        <div class="flex items-center justify-between gap-3">
            <dt class="text-neutral-600">Subtotal</dt>
            <dd><x-price :amount="$order->subtotal" /></dd>
        </div>
        <div class="flex items-center justify-between gap-3">
            <dt class="text-neutral-600">Ongkos kirim</dt>
            <dd><x-price :amount="$order->shipping_cost" /></dd>
        </div>
        <div class="flex items-center justify-between gap-3 border-t border-neutral-200 pt-2 font-semibold">
            <dt>Total</dt>
            <dd><x-price :amount="$order->total" /></dd>
        </div>
    </dl>

    <dl class="mt-8 grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Status pembayaran</dt>
            <dd class="mt-1 font-semibold">{{ $order->payment_status->label() }}</dd>
        </div>
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Status pesanan</dt>
            <dd class="mt-1 font-semibold">{{ $order->status->label() }}</dd>
        </div>
    </dl>

    <p class="mt-6 text-xs text-neutral-600">
        Invoice dibuat dari data pesanan yang tersimpan, termasuk harga dan nama produk saat pembelian.
        Status pembayaran mengikuti notifikasi resmi Midtrans.
    </p>

    <p class="mt-6 text-sm print:hidden">
        <a href="{{ route('account.orders.show', $order) }}" class="underline">&larr; Kembali ke detail pesanan</a>
    </p>

    <script>
        document.getElementById('print-invoice')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</x-layouts.account>
