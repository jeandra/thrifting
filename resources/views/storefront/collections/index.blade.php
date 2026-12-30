<x-layouts.storefront title="Koleksi" description="Koleksi curated produk thrift pilihan.">
    <h1 class="text-2xl font-semibold">Koleksi</h1>

    @if ($collections->isEmpty())
        <p class="mt-4 text-sm text-neutral-600">Belum ada koleksi yang dipublikasikan.</p>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
    @endif
</x-layouts.storefront>
