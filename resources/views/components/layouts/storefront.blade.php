@props(['title' => null, 'description' => null, 'canonical' => null, 'noindex' => false, 'image' => null])

@php
    $cartCount = app(\App\Services\Cart\CartService::class)->count();
    $pageTitle = $title ? $title.' — '.config('app.name') : config('app.name');
    $canonicalUrl = $canonical ?? url()->current();
    $robots = $noindex ? 'noindex,nofollow' : 'index,follow';
    $imageUrl = $image
        ? (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://']) ? $image : url($image))
        : null;
    $policyLinks = [
        'shipping' => 'Pengiriman',
        'refund' => 'Pengembalian',
        'privacy' => 'Privasi',
        'terms' => 'Syarat & Ketentuan',
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>

    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif

    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">

    @if ($description)
        <meta property="og:description" content="{{ $description }}">
    @endif

    @if ($imageUrl)
        <meta property="og:image" content="{{ $imageUrl }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white text-neutral-900 antialiased">
    <header class="border-b border-neutral-200">
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('home') }}" class="text-sm font-semibold uppercase tracking-[0.2em]">
                {{ config('app.name') }}
            </a>

            <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-5 text-sm">
                <a href="{{ route('home') }}" class="hover:underline">Home</a>
                <a href="{{ route('collections.index') }}" class="hover:underline">Koleksi</a>
                <a href="{{ route('search') }}" class="hover:underline">Cari</a>
                <a href="{{ route('contact.show') }}" class="hover:underline">Kontak</a>

                @if (Route::has('cart.index'))
                    <a href="{{ route('cart.index') }}" class="flex items-center hover:underline">
                        Keranjang
                        @if ($cartCount > 0)
                            <span class="ml-1 rounded-full bg-neutral-900 px-1.5 py-0.5 text-xs font-medium text-white">{{ $cartCount }}</span>
                        @endif
                    </a>
                @endif

                @auth
                    <a href="{{ route('account.index') }}" class="hover:underline">Akun</a>
                @elseif (Route::has('login'))
                    <a href="{{ route('login') }}" class="hover:underline">Masuk</a>
                @endif
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-neutral-200">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 py-6 text-xs text-neutral-500 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-2">
                <nav aria-label="Kebijakan" class="flex flex-wrap gap-x-4 gap-y-1">
                    @foreach ($policyLinks as $slug => $label)
                        <a href="{{ route('policies.show', $slug) }}" class="hover:underline">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('contact.show') }}" class="hover:underline">Kontak</a>
                </nav>

                <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Setiap produk thrift adalah satu-satunya.</p>
            </div>

            <p class="max-w-sm">Kondisi, ukuran, dan cacat produk dicatat apa adanya sesuai barang yang dijual.</p>
        </div>
    </footer>
</body>
</html>
