@php($paragraphs = preg_split('/\n{2,}/', trim($body)) ?: [])
@php($metaDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $paragraphs[0] ?? '')), 155))

<x-layouts.storefront :title="$title" :description="$metaDescription">
    <nav aria-label="Breadcrumb" class="text-xs text-neutral-500">
        <a href="{{ route('home') }}" class="hover:underline">Home</a>
        <span aria-hidden="true">/</span>
        <span>{{ $title }}</span>
    </nav>

    <h1 class="mt-4 text-3xl font-semibold tracking-tight">{{ $title }}</h1>

    <div class="mt-6 max-w-2xl space-y-4 text-sm leading-relaxed text-neutral-700">
        @foreach ($paragraphs as $paragraph)
            <p>{{ trim($paragraph) }}</p>
        @endforeach
    </div>
</x-layouts.storefront>
