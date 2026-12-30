<x-layouts.account :title="'Pesanan '.$order->order_number">
    @php
        $pending = $order->status === \App\Enums\OrderStatus::PendingPayment;
        $closed = in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Refunded], true);
    @endphp

    <a href="{{ route('account.orders.index') }}" class="text-sm text-neutral-600 hover:underline">&larr; Semua pesanan</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Pesanan {{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-neutral-600">Dibuat {{ $order->created_at?->format('d/m/Y H:i') }}</p>
        </div>

        <div class="flex flex-wrap gap-3 text-sm">
            @if ($pending)
                <a href="{{ route('checkout.pay', $order) }}" class="rounded-md bg-neutral-900 px-4 py-2 font-medium text-white hover:bg-neutral-800">
                    Lanjutkan pembayaran
                </a>
            @endif

            <a href="{{ route('account.orders.invoice', $order) }}" class="rounded-md border border-neutral-300 px-4 py-2 hover:border-neutral-900">
                Invoice
            </a>
        </div>
    </div>

    <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-3">
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Status pesanan</dt>
            <dd class="mt-1 font-semibold">{{ $order->status->label() }}</dd>
        </div>
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Status pembayaran</dt>
            <dd class="mt-1 font-semibold">{{ $order->payment_status->label() }}</dd>
        </div>
        <div class="rounded-lg border border-neutral-200 p-4">
            <dt class="text-neutral-600">Total</dt>
            <dd class="mt-1 font-semibold"><x-price :amount="$order->total" /></dd>
        </div>
    </dl>

    <section class="mt-8" aria-labelledby="status-timeline-heading">
        <h2 id="status-timeline-heading" class="text-lg font-semibold">Perjalanan pesanan</h2>
        @php
            $timeline = [
                \App\Enums\OrderStatus::PendingPayment,
                \App\Enums\OrderStatus::Paid,
                \App\Enums\OrderStatus::Processing,
                \App\Enums\OrderStatus::Packed,
                \App\Enums\OrderStatus::Shipped,
                \App\Enums\OrderStatus::Delivered,
            ];
            $currentIndex = array_search($order->status, $timeline, true);
            $isClosed = in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Refunded], true);
        @endphp
        <ol class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($timeline as $index => $step)
                @php($completed = $currentIndex !== false && $index <= $currentIndex)
                <li class="rounded-lg border {{ $completed ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-neutral-200 bg-white' }} p-4">
                    <span class="text-xs font-semibold uppercase tracking-wide">{{ $index + 1 }}</span>
                    <p class="mt-1 font-medium">{{ $step->label() }}</p>
                    @if ($completed)
                        <p class="mt-1 text-xs {{ $completed ? 'text-neutral-300' : 'text-neutral-600' }}">Selesai</p>
                    @endif
                </li>
            @endforeach
        </ol>
        @if ($isClosed)
            <p class="mt-3 text-sm text-neutral-600">Pesanan berakhir dengan status {{ $order->status->label() }}.</p>
        @endif
    </section>

    @if ($pending)
        <p class="mt-4 max-w-prose text-sm text-neutral-600">
            Item pesanan ini dikunci selama 30 menit sejak pesanan dibuat. Kalau pembayaran belum selesai dalam
            waktu itu, pesanan dibatalkan otomatis dan stoknya kembali tersedia.
        </p>
    @endif

    <section class="mt-8" aria-labelledby="tracking-heading">
        <h2 id="tracking-heading" class="text-lg font-semibold">Pengiriman</h2>

        @if ($order->tracking_number)
            <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-neutral-600">Kurir</dt>
                    <dd class="font-semibold">{{ $order->shipping_carrier ?: 'Kurir rekanan' }}</dd>
                </div>
                <div>
                    <dt class="text-neutral-600">Nomor resi</dt>
                    <dd class="font-mono font-semibold">{{ $order->tracking_number }}</dd>
                </div>
                @if ($order->shipped_at)
                    <div>
                        <dt class="text-neutral-600">Dikirim</dt>
                        <dd>{{ $order->shipped_at->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
                @if ($order->delivered_at)
                    <div>
                        <dt class="text-neutral-600">Diterima</dt>
                        <dd>{{ $order->delivered_at->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
            </dl>

            <p class="mt-3 text-xs text-neutral-600">
                Lacak paket dengan nomor resi di atas melalui kanal resmi kurir.
                <a href="{{ route('policies.show', 'shipping') }}" class="underline">Info pengiriman</a>
            </p>
        @elseif ($closed)
            <p class="mt-3 text-sm text-neutral-600">Pesanan ini tidak dikirim.</p>
        @elseif ($pending)
            <p class="mt-3 text-sm text-neutral-600">
                Nomor resi muncul di sini setelah pembayaran terverifikasi dan paket diserahkan ke kurir.
            </p>
        @else
            <p class="mt-3 text-sm text-neutral-600">
                Paket sedang disiapkan dan dikirim 1–2 hari kerja setelah pembayaran terverifikasi.
                Nomor resi muncul di sini setelah diserahkan ke kurir.
            </p>
        @endif
    </section>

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
        Ada kendala dengan pesanan ini?
        <a href="{{ route('contact.show') }}" class="underline">Hubungi kami</a> dengan menyertakan nomor pesanan.
    </p>
</x-layouts.account>
