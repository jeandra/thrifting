@props(['product'])

@php($image = $product->primaryImage())

<article class="group">
    <a href="{{ route('products.show', $product->slug) }}" class="block">
        @if ($image)
            <img
                src="{{ $image->url() }}"
                alt="{{ $image->alt_text }}"
                width="480"
                height="640"
                loading="lazy"
                class="aspect-[3/4] w-full rounded object-cover transition group-hover:opacity-90"
            >
        @else
            <div class="aspect-[3/4] w-full rounded bg-neutral-100"></div>
        @endif

        <h3 class="mt-3 text-sm font-medium">{{ $product->name }}</h3>
        <x-price :amount="$product->price" class="text-sm text-neutral-700" />

        @if ($product->isSoldOut())
            <span class="mt-1 block text-xs uppercase tracking-wide text-neutral-500">Stok habis</span>
        @elseif ($product->is_one_of_one)
            <span class="mt-1 block text-xs uppercase tracking-wide text-neutral-500">One of One</span>
        @endif
    </a>
</article>
