<x-layouts.storefront :description="'Produk thrift pilihan, satu-satunya, dengan kondisi dan ukuran yang dicatat apa adanya.'">
    <section class="max-w-2xl">
        <h1 class="text-3xl font-semibold tracking-tight">Thrift pilihan, satu-satunya.</h1>
        <p class="mt-3 text-sm text-neutral-600">
            Setiap item diperiksa, diukur, dan didokumentasikan. Kalau ada cacat, kami tulis di halaman produk.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('search') }}" class="rounded bg-neutral-900 px-4 py-2 text-sm font-medium text-white">Lihat semua produk</a>
            <a href="{{ route('collections.index') }}" class="rounded border border-neutral-300 px-4 py-2 text-sm font-medium">Koleksi</a>
        </div>
    </section>

    @if ($collections->isNotEmpty())
        <section class="mt-12">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-lg font-semibold">Koleksi unggulan</h2>
                <a href="{{ route('collections.index') }}" class="text-sm text-neutral-600 hover:underline">Semua koleksi</a>
            </div>

            <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($collections as $collection)
                    <li>
                        <a href="{{ route('collections.show', $collection->slug) }}" class="block rounded border border-neutral-200 p-4 hover:border-neutral-400">
                            <p class="text-sm font-medium">{{ $collection->name }}</p>
                            @if ($collection->description)
                                <p class="mt-1 text-xs text-neutral-600">{{ $collection->description }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-12">
        <div class="flex items-baseline justify-between gap-4">
            <h2 class="text-lg font-semibold">Produk terbaru</h2>
            <a href="{{ route('search') }}" class="text-sm text-neutral-600 hover:underline">Lihat semua</a>
        </div>

        @if ($products->isEmpty())
            <p class="mt-4 text-sm text-neutral-600">Belum ada produk yang tersedia.</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.storefront>
