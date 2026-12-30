<x-layouts.storefront title="Status pesanan" :noindex="true">
    @php($pending = $order->status === \App\Enums\OrderStatus::PendingPayment)

    <h1 class="text-3xl font-semibold tracking-tight">
        {{ $pending ? 'Pesanan menunggu pembayaran' : 'Pesanan diterima' }}
    </h1>

    <p class="mt-2 text-sm text-neutral-600">
        Nomor pesanan <span class="font-semibold text-neutral-900">{{ $order->order_number }}</span> ·
        {{ $order->created_at?->format('d/m/Y H:i') }}
    </p>

    <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Status pesanan</dt>
            <dd class="mt-1 font-semibold">{{ $order->status->label() }}</dd>
        </div>
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Status pembayaran</dt>
            <dd class="mt-1 font-semibold">{{ $order->payment_status->label() }}</dd>
        </div>
    </dl>

    @if ($pending)
        <p class="mt-4 max-w-prose text-sm text-neutral-600">
            Item pesanan ini sudah dikunci untukmu selama 30 menit. Kalau pembayaran belum selesai dalam waktu itu,
            pesanan dibatalkan otomatis dan stoknya kembali tersedia.
        </p>

        <a href="{{ route('checkout.pay', $order) }}" class="mt-4 inline-block rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800">
            Lanjutkan pembayaran
        </a>
    @elseif ($order->status === \App\Enums\OrderStatus::Paid)
        <p class="mt-4 max-w-prose text-sm text-neutral-600">
            Pembayaran diterima. Pesanan disiapkan manual dalam 1–2 hari kerja, lalu nomor resi dikirim ke akunmu.
        </p>
    @endif

    <section class="mt-8" aria-labelledby="order-items-heading">
        <h2 id="order-items-heading" class="text-lg font-semibold">Produk</h2>

        <ul class="mt-4 divide-y divide-neutral-200 border-y border-neutral-200">
            @foreach ($order->items as $item)
                <li class="flex flex-wrap items-center justify-between gap-3 py-4 text-sm">
                    <span>
                        <a href="{{ route('products.show', $item->product_slug) }}" class="font-semibold hover:underline">{{ $item->product_name }}</a>
                        <span class="text-neutral-600"> × {{ $item->quantity }}</span>
                        @if ($item->size_label)
                            <span class="ml-2 rounded border border-neutral-300 px-2 py-0.5 text-xs">{{ $item->size_label }}</span>
                        @endif
                    </span>
                    <x-price :amount="$item->line_total" />
                </li>
            @endforeach
        </ul>

        <dl class="mt-4 space-y-2 text-sm">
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
    </section>

    @if ($order->shippingAddress)
        <section class="mt-8" aria-labelledby="order-address-heading">
            <h2 id="order-address-heading" class="text-lg font-semibold">Dikirim ke</h2>

            <address class="mt-3 text-sm not-italic text-neutral-600">
                <span class="block font-semibold text-neutral-900">{{ $order->shippingAddress->recipient_name }}</span>
                <span class="block">{{ $order->shippingAddress->phone }}</span>
                <span class="block">
                    {{ $order->shippingAddress->line1 }}@if ($order->shippingAddress->line2), {{ $order->shippingAddress->line2 }}@endif,
                    {{ $order->shippingAddress->city }}, {{ $order->shippingAddress->province }} {{ $order->shippingAddress->postal_code }}
                </span>
            </address>
        </section>
    @endif

    <p class="mt-8 text-sm text-neutral-600">
        Status pembayaran dan pengiriman diperbarui dari notifikasi resmi Midtrans dan proses gudang.
        Simpan nomor pesanan ini untuk menghubungi kami.
        <a href="{{ route('account.orders.show', $order) }}" class="underline">Buka detail pesanan</a>.
    </p>
</x-layouts.storefront>
