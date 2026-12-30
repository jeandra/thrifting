<x-layouts.storefront title="Checkout" :noindex="true">
    <h1 class="text-3xl font-semibold tracking-tight">Checkout</h1>

    @if (session('error'))
        <p class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            {{ session('error') }}
        </p>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-[2fr_1fr]">
        <form method="POST" action="{{ route('checkout.store') }}" class="space-y-8">
            @csrf

            <section aria-labelledby="shipping-heading">
                <h2 id="shipping-heading" class="text-lg font-semibold">Alamat pengiriman</h2>

                @if ($addresses->isEmpty())
                    <p class="mt-4 rounded-lg border border-dashed border-neutral-300 p-6 text-sm text-neutral-600">
                        Belum ada alamat tersimpan. Tambahkan alamat pengiriman dulu, lalu kembali ke checkout.
                    </p>

                    <a href="{{ route('account.addresses.create') }}" class="mt-4 inline-block rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
                        Tambah alamat
                    </a>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($addresses as $address)
                            <li>
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-neutral-200 p-4 hover:border-neutral-400">
                                    <input
                                        type="radio"
                                        name="address_id"
                                        value="{{ $address->id }}"
                                        class="mt-1"
                                        @checked((int) old('address_id', $addresses->first()->id) === $address->id)
                                        required
                                    >

                                    <span class="text-sm">
                                        <span class="block font-semibold">
                                            @if ($address->is_default)
                                                <span class="mr-2 rounded bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">Utama</span>
                                            @endif
                                            {{ $address->label ?: 'Alamat' }} — {{ $address->recipient_name }}
                                        </span>
                                        <span class="mt-1 block text-neutral-600">{{ $address->phone }}</span>
                                        <span class="mt-1 block text-neutral-600">
                                            {{ $address->line1 }}@if ($address->line2), {{ $address->line2 }}@endif,
                                            {{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}
                                        </span>
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>

                    <p class="mt-3 text-sm text-neutral-600">
                        Butuh alamat lain?
                        <a href="{{ route('account.addresses.create') }}" class="underline">Tambah alamat</a>
                    </p>
                @endif

                @error('address_id')
                    <p class="mt-3 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </section>

            <section aria-labelledby="items-heading">
                <h2 id="items-heading" class="text-lg font-semibold">Produk yang dipesan</h2>

                <ul class="mt-4 divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($lines as $line)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-4 text-sm">
                            <span>
                                <span class="font-semibold">{{ $line->productName() }}</span>
                                <span class="text-neutral-600"> × {{ $line->quantity }}</span>
                                @if ($line->product?->size_label)
                                    <span class="ml-2 rounded border border-neutral-300 px-2 py-0.5 text-xs">{{ $line->product->size_label }}</span>
                                @endif
                            </span>
                            <x-price :amount="$line->lineTotal()" />
                        </li>
                    @endforeach
                </ul>
            </section>

            <button
                type="submit"
                class="rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:cursor-not-allowed disabled:bg-neutral-400"
                @disabled($addresses->isEmpty())
            >
                Buat pesanan dan bayar
            </button>
        </form>

        <aside class="h-fit rounded-lg border border-neutral-200 p-5" aria-labelledby="summary-heading">
            <h2 id="summary-heading" class="text-lg font-semibold">Ringkasan</h2>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-neutral-600">Subtotal</dt>
                    <dd><x-price :amount="$subtotal" /></dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-neutral-600">Ongkos kirim</dt>
                    <dd><x-price :amount="$shippingCost" /></dd>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-neutral-200 pt-2 font-semibold">
                    <dt>Total</dt>
                    <dd><x-price :amount="$total" /></dd>
                </div>
            </dl>

            <p class="mt-4 text-xs text-neutral-600">
                Ongkos kirim tetap untuk seluruh Indonesia. Stok item dikunci 30 menit setelah pesanan dibuat;
                kalau pembayaran belum selesai dalam waktu itu, pesanan dibatalkan dan stok kembali tersedia.
            </p>
        </aside>
    </div>
</x-layouts.storefront>
