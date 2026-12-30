@php($issueLabels = [
    'sold_out' => 'Stok habis',
    'insufficient_stock' => 'Stok tidak mencukupi',
    'unavailable' => 'Produk tidak tersedia',
])

<x-layouts.storefront title="Keranjang" :noindex="true">
    <h1 class="text-3xl font-semibold tracking-tight">Keranjang</h1>

    @if (session('status'))
        <p class="mt-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            {{ session('status') }}
        </p>
    @endif

    @if (session('error'))
        <p class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            {{ session('error') }}
        </p>
    @endif

    @if ($lines->isEmpty())
        <p class="mt-8 rounded-lg border border-dashed border-neutral-300 p-6 text-sm text-neutral-600">
            Keranjang masih kosong.
        </p>

        <a href="{{ route('collections.index') }}" class="mt-4 inline-block rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Lihat koleksi
        </a>
    @else
        <ul class="mt-8 divide-y divide-neutral-200 border-y border-neutral-200">
            @foreach ($lines as $line)
                <li class="flex flex-wrap items-start gap-4 py-6">
                    @if ($line->product && $line->product->primaryImage())
                        <img
                            src="{{ $line->product->primaryImage()->url() }}"
                            alt="{{ $line->product->primaryImage()->alt_text }}"
                            width="80"
                            height="104"
                            class="h-26 w-20 rounded object-cover"
                        >
                    @else
                        <div class="h-26 w-20 rounded bg-neutral-100" aria-hidden="true"></div>
                    @endif

                    <div class="min-w-40 flex-1">
                        <p class="text-sm font-semibold">{{ $line->productName() }}</p>

                        @if ($line->product)
                            <p class="mt-1 text-sm text-neutral-600">
                                <x-price :amount="$line->unitPrice()" /> per item
                            </p>
                        @endif

                        @if (! $line->isAvailable())
                            <p class="mt-2 inline-block rounded border border-amber-300 bg-amber-50 px-2 py-1 text-xs text-amber-900">
                                {{ $issueLabels[$line->issue] ?? 'Tidak tersedia' }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-end gap-4">
                        <form method="POST" action="{{ route('cart.items.update', $line->productId) }}" class="flex items-end gap-2">
                            @csrf
                            @method('patch')

                            <label for="quantity-{{ $line->productId }}" class="text-sm">
                                <span class="block text-neutral-600">Jumlah</span>
                                <input
                                    id="quantity-{{ $line->productId }}"
                                    name="quantity"
                                    type="number"
                                    value="{{ $line->quantity }}"
                                    min="1"
                                    max="10"
                                    class="mt-1 w-20 rounded border border-neutral-300 px-2 py-1"
                                >
                            </label>

                            <button type="submit" class="rounded border border-neutral-300 px-3 py-1 text-sm hover:border-neutral-900">
                                Perbarui
                            </button>
                        </form>

                        <p class="text-sm font-semibold">
                            <x-price :amount="$line->lineTotal()" />
                        </p>

                        <form method="POST" action="{{ route('cart.items.destroy', $line->productId) }}">
                            @csrf
                            @method('delete')

                            <button type="submit" class="text-sm underline">Hapus</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
            <p class="text-lg font-semibold">
                Total <x-price :amount="$subtotal" />
            </p>

            @if (Route::has('checkout.index'))
                <a href="{{ route('checkout.index') }}" class="rounded-md bg-neutral-900 px-5 py-2 text-sm font-medium text-white hover:bg-neutral-800">
                    Lanjut ke checkout
                </a>
            @else
                <p class="rounded-md border border-neutral-300 px-5 py-2 text-sm text-neutral-600">
                    Lanjut ke checkout — segera tersedia.
                </p>
            @endif
        </div>
    @endif
</x-layouts.storefront>
