@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' — '.config('app.name') : config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white text-neutral-900 antialiased">
    <header class="border-b border-neutral-200 print:hidden">
        <div class="mx-auto flex w-full max-w-4xl flex-wrap items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('home') }}" class="text-sm font-semibold uppercase tracking-[0.2em]">
                {{ config('app.name') }}
            </a>

            <nav aria-label="Navigasi akun" class="flex flex-wrap items-center gap-5 text-sm">
                <a href="{{ route('account.index') }}" class="hover:underline">Akun</a>
                <a href="{{ route('account.orders.index') }}" class="hover:underline">Pesanan</a>
                <a href="{{ route('account.profile.edit') }}" class="hover:underline">Profil</a>
                <a href="{{ route('account.addresses.index') }}" class="hover:underline">Alamat</a>
                <a href="{{ route('home') }}" class="hover:underline">Kembali ke toko</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="hover:underline">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8">
        @if (session('status'))
            <p class="mb-6 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
                {{ session('status') }}
            </p>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-neutral-200 print:hidden">
        <div class="mx-auto w-full max-w-4xl px-4 py-6 text-xs text-neutral-500">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}.</p>
        </div>
    </footer>
</body>
</html>
