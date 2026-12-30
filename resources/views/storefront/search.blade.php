<x-layouts.storefront title="Cari produk" description="Cari produk thrift berdasarkan nama, brand, kategori, ukuran, atau kondisi.">
    <h1 class="text-2xl font-semibold">Cari produk</h1>

    <form method="GET" action="{{ route('search') }}" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <label class="text-sm">
            <span class="block text-neutral-600">Kata kunci</span>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="mt-1 w-full rounded border border-neutral-300 px-3 py-2">
        </label>

        <label class="text-sm">
            <span class="block text-neutral-600">Kategori</span>
            <select name="category" class="mt-1 w-full rounded border border-neutral-300 px-3 py-2">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            <span class="block text-neutral-600">Ukuran</span>
            <input type="text" name="size" value="{{ $filters['size'] ?? '' }}" maxlength="50" class="mt-1 w-full rounded border border-neutral-300 px-3 py-2">
        </label>

        <label class="text-sm">
            <span class="block text-neutral-600">Kondisi</span>
            <select name="condition" class="mt-1 w-full rounded border border-neutral-300 px-3 py-2">
                <option value="">Semua kondisi</option>
                @foreach ($conditions as $condition)
                    <option value="{{ $condition->value }}" @selected(($filters['condition'] ?? '') === $condition->value)>{{ $condition->label() }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            <span class="block text-neutral-600">Urutkan</span>
            <select name="sort" class="mt-1 w-full rounded border border-neutral-300 px-3 py-2">
                @foreach (['newest' => 'Terbaru', 'price_asc' => 'Harga terendah', 'price_desc' => 'Harga tertinggi', 'name_asc' => 'Nama A-Z'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <div class="flex items-end gap-2">
            <button type="submit" class="rounded bg-neutral-900 px-4 py-2 text-sm font-medium text-white">Cari</button>
            <a href="{{ route('search') }}" class="rounded border border-neutral-300 px-4 py-2 text-sm">Reset</a>
        </div>
    </form>

    <p class="mt-6 text-xs text-neutral-500">{{ $products->total() }} produk ditemukan</p>

    @if ($products->isEmpty())
        <p class="mt-4 text-sm text-neutral-600">Produk tidak ditemukan</p>
    @else
        <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div class="mt-8">{{ $products->links() }}</div>
    @endif
</x-layouts.storefront>
