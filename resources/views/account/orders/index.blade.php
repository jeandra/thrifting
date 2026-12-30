<x-layouts.account title="Pesanan">
    <h1 class="text-2xl font-semibold tracking-tight">Pesanan</h1>
    <p class="mt-2 text-sm text-neutral-600">Semua pesanan yang pernah kamu buat di toko ini.</p>

    @if ($orders->isEmpty())
        <div class="mt-8 rounded-lg border border-dashed border-neutral-300 p-6 text-sm text-neutral-600">
            <p>Belum ada pesanan.</p>
            <a href="{{ route('collections.index') }}" class="mt-3 inline-block rounded-md bg-neutral-900 px-4 py-2 text-sm text-white hover:bg-neutral-800">
                Mulai belanja
            </a>
        </div>
    @else
        <ul class="mt-6 space-y-4">
            @foreach ($orders as $order)
                <li class="rounded-lg border border-neutral-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <a href="{{ route('account.orders.show', $order) }}" class="font-semibold hover:underline">
                                {{ $order->order_number }}
                            </a>
                            <p class="mt-1 text-xs text-neutral-500">
                                {{ $order->created_at?->format('d/m/Y H:i') }} · {{ $order->items_count }} produk
                            </p>
                        </div>

                        <div class="text-right text-sm">
                            <x-price :amount="$order->total" />
                            <p class="mt-1 text-xs text-neutral-600">
                                {{ $order->status->label() }} · {{ $order->payment_status->label() }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-4 text-sm">
                        <a href="{{ route('account.orders.show', $order) }}" class="underline">Lihat detail</a>
                        <a href="{{ route('account.orders.invoice', $order) }}" class="underline">Invoice</a>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    @endif
</x-layouts.account>
