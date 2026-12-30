@php($metaDescription = $collection->description ?: 'Koleksi '.$collection->name.' dari '.config('app.name').'.')

<x-layouts.storefront :title="$collection->name" :description="$metaDescription">
    <nav aria-label="Breadcrumb" class="text-xs text-neutral-500">
        <a href="{{ route('home') }}" class="hover:underline">Home</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('collections.index') }}" class="hover:underline">Koleksi</a>
    </nav>

    <h1 class="mt-4 text-2xl font-semibold">{{ $collection->name }}</h1>

    @if ($collection->description)
        <p class="mt-2 max-w-2xl text-sm text-neutral-600">{{ $collection->description }}</p>
    @endif

    @if ($products->isEmpty())
        <p class="mt-6 text-sm text-neutral-600">Produk tidak ditemukan</p>
    @else
        <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div class="mt-8">{{ $products->links() }}</div>
    @endif
</x-layouts.storefront>
