@php($metaDescription = $product->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($product->description), 155))

<x-layouts.storefront
    :title="$product->name"
    :description="$metaDescription"
    :image="$product->primaryImage()?->url()"
>
    <nav aria-label="Breadcrumb" class="text-xs text-neutral-500">
        <a href="{{ route('home') }}" class="hover:underline">Home</a>
        <span aria-hidden="true">/</span>
        <span>{{ $product->name }}</span>
    </nav>

    <div class="mt-6 grid gap-10 lg:grid-cols-2">
        <section aria-label="Galeri produk" class="space-y-3">
            @php($images = $product->images)
            @php($primary = $product->primaryImage())

            @if ($primary)
                <img
                    src="{{ $primary->url() }}"
                    alt="{{ $primary->alt_text }}"
                    width="720"
                    height="960"
                    class="aspect-[3/4] w-full rounded object-cover"
                >

                @if ($images->count() > 1)
                    <div class="grid grid-cols-4 gap-2">
                        @foreach ($images as $image)
                            <img
                                src="{{ $image->url() }}"
                                alt="{{ $image->alt_text }}"
                                width="160"
                                height="213"
                                loading="lazy"
                                class="aspect-[3/4] w-full rounded object-cover"
                            >
                        @endforeach
                    </div>
                @endif
            @else
                <div class="aspect-[3/4] w-full rounded bg-neutral-100"></div>
            @endif
        </section>

        <section class="space-y-5">
            <h1 class="text-2xl font-semibold">{{ $product->name }}</h1>

            <p class="flex items-baseline gap-3">
                <x-price :amount="$product->price" class="text-lg font-medium" />
                @if ($product->compare_at_price)
                    <x-price :amount="$product->compare_at_price" class="text-sm text-neutral-500 line-through" />
                @endif
            </p>

            <div class="flex flex-wrap gap-2 text-xs uppercase tracking-wide">
                @if ($product->is_one_of_one)
                    <span class="rounded bg-neutral-900 px-2 py-1 text-white">One of One</span>
                @else
                    <span class="rounded border border-neutral-300 px-2 py-1">Limited · {{ $product->availableQuantity() }} tersedia</span>
                @endif

                <span class="rounded border border-neutral-300 px-2 py-1">Kondisi {{ $product->condition->label() }}</span>
            </div>

            <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                @foreach (['brand' => 'Brand', 'size_label' => 'Ukuran', 'material' => 'Material', 'color' => 'Warna'] as $field => $label)
                    @if ($product->{$field})
                        <div>
                            <dt class="text-neutral-500">{{ $label }}</dt>
                            <dd>{{ $product->{$field} }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>

            @if ($product->measurements)
                <div>
                    <h2 class="text-sm font-medium">Pengukuran</h2>
                    <dl class="mt-2 space-y-1 text-sm">
                        @foreach ($product->measurements as $key => $value)
                            <div class="flex justify-between gap-4 border-b border-neutral-100 pb-1">
                                <dt class="text-neutral-500">{{ \Illuminate\Support\Str::headline($key) }}</dt>
                                <dd>{{ $value }} cm</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif

            <div>
                <h2 class="text-sm font-medium">Kondisi & cacat</h2>
                <p class="mt-1 text-sm text-neutral-700">{{ $product->defects ?: 'Tidak ada cacat tercatat.' }}</p>
            </div>

            @if ($product->care_instructions)
                <div>
                    <h2 class="text-sm font-medium">Perawatan</h2>
                    <p class="mt-1 text-sm text-neutral-700">{{ $product->care_instructions }}</p>
                </div>
            @endif

            <div class="space-y-1 text-sm text-neutral-700">
                <p><span class="font-medium">Pengiriman:</span> dikirim 1–2 hari kerja setelah pembayaran terverifikasi.</p>
                <p><span class="font-medium">Pengembalian:</span> hubungi kami maksimal 3 hari setelah paket diterima bila ada masalah.</p>
            </div>

            @if (session('status'))
                <p class="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
                    {{ session('status') }}
                </p>
            @endif

            @if (session('error'))
                <p class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    {{ session('error') }}
                </p>
            @endif

            @if ($product->isPurchasable())
                <form method="POST" action="{{ route('cart.items.store') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <label for="quantity" class="text-sm">
                        <span class="block text-neutral-600">Jumlah</span>
                        <input
                            id="quantity"
                            name="quantity"
                            type="number"
                            value="1"
                            min="1"
                            max="{{ min(10, $product->availableQuantity()) }}"
                            class="mt-1 w-20 rounded border border-neutral-300 px-2 py-2"
                        >
                    </label>

                    <button type="submit" class="rounded bg-neutral-900 px-4 py-2 text-sm font-medium text-white">
                        Tambah ke keranjang
                    </button>
                </form>
            @else
                <p class="rounded border border-neutral-300 px-4 py-2 text-sm text-neutral-600">Stok habis</p>
            @endif

            <p class="text-sm leading-relaxed text-neutral-700">{{ $product->description }}</p>
        </section>
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-14">
            <h2 class="text-lg font-semibold">Produk terkait</h2>

            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($related as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif

    @foreach ([$productSchema, $breadcrumbSchema] as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endforeach
</x-layouts.storefront>
