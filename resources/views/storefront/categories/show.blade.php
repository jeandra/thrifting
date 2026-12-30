@php($metaDescription = $category->description ?: 'Produk '.$category->name.' thrift pilihan di '.config('app.name').'.')

<x-layouts.storefront :title="$category->name" :description="$metaDescription">
    <nav aria-label="Breadcrumb" class="text-xs text-neutral-500">
        <a href="{{ route('home') }}" class="hover:underline">Home</a>
        <span aria-hidden="true">/</span>
        <span>{{ $category->name }}</span>
    </nav>

    <h1 class="mt-4 text-2xl font-semibold">{{ $category->name }}</h1>

    @if ($category->description)
        <p class="mt-2 max-w-2xl text-sm text-neutral-600">{{ $category->description }}</p>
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
