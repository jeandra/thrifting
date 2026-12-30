@props(['title' => null])

@php
    $adminUser = auth()->user();
    $initials = $adminUser
        ? \Illuminate\Support\Str::of($adminUser->name)->explode(' ')->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('')
        : 'A';
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'path' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
        ['label' => 'Produk', 'route' => 'admin.products.index', 'pattern' => 'admin.products.*', 'path' => 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'],
        ['label' => 'Kategori', 'route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'path' => 'M6 6.878V6a2.25 2.25 0 012.25-2.25h7.5A2.25 2.25 0 0118 6v.878m-12 0c.235-.083.487-.128.75-.128h10.5c.263 0 .515.045.75.128m-12 0A2.25 2.25 0 004.5 9v.878m13.5-3A2.25 2.25 0 0119.5 9v.878m0 0a2.246 2.246 0 00-.75-.128H5.25c-.263 0-.515.045-.75.128m15 0A2.25 2.25 0 0121 12v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6c0-.98.626-1.813 1.5-2.122'],
        ['label' => 'Koleksi', 'route' => 'admin.collections.index', 'pattern' => 'admin.collections.*', 'path' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z'],
        ['label' => 'Pesanan', 'route' => 'admin.orders.index', 'pattern' => 'admin.orders.*', 'path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ['label' => 'Pelanggan', 'route' => 'admin.customers.index', 'pattern' => 'admin.customers.*', 'path' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
        ['label' => 'Audit log', 'route' => 'admin.audit-logs.index', 'pattern' => 'admin.audit-logs.*', 'path' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z'],
        ['label' => 'Keamanan', 'route' => 'admin.security.show', 'pattern' => 'admin.security.*', 'path' => 'M12 3l7.5 3v5.25c0 4.5-3 8.25-7.5 9.75-4.5-1.5-7.5-5.25-7.5-9.75V6L12 3zm-3.75 8.25L10.5 13.5l3.75-3.75'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' — Admin '.config('app.name') : 'Admin — '.config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f5fb] text-neutral-900 antialiased">
    <div class="flex min-h-screen">
        <div data-admin-nav-backdrop class="fixed inset-0 z-30 hidden bg-neutral-900/40 backdrop-blur-sm lg:hidden"></div>

        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-gradient-to-b from-indigo-600 via-indigo-700 to-violet-900 text-white shadow-xl lg:static lg:flex lg:shrink-0">
            <div class="flex h-20 items-center px-6">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-white/15 text-lg font-bold text-white shadow-inner">T</span>
                    <span>
                        <span class="block text-base font-semibold tracking-tight">Thrift Admin</span>
                        <span class="block text-[10px] font-medium uppercase tracking-[0.22em] text-indigo-200">Dashboard</span>
                    </span>
                </a>
            </div>

            <nav aria-label="Navigasi admin" class="mt-4 flex-1 space-y-1.5 overflow-y-auto px-4">
                @foreach ($navigation as $item)
                    @php($isActive = request()->routeIs($item['pattern']))
                    <a
                        href="{{ route($item['route']) }}"
                        @class([
                            'flex items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-medium transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white',
                            'bg-white text-indigo-700 shadow-sm' => $isActive,
                            'text-indigo-100 hover:bg-white/10 hover:text-white' => ! $isActive,
                        ])
                        @if ($isActive) aria-current="page" @endif
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['path'] }}" />
                        </svg>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="px-4 pb-5 pt-4">
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-inset ring-white/10">
                    <p class="text-sm font-semibold">Tampilan toko</p>
                    <p class="mt-1 text-xs leading-relaxed text-indigo-100">Cek halaman publik yang dilihat pelanggan.</p>
                    <a href="{{ route('home') }}" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        Toko
                    </a>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 border-b border-indigo-100/80 bg-white/95 backdrop-blur">
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            data-admin-nav-toggle
                            aria-controls="admin-sidebar"
                            aria-expanded="false"
                            aria-label="Buka menu admin"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-neutral-200 text-neutral-700 hover:bg-neutral-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 lg:hidden"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-indigo-500">Admin panel</p>
                            <p class="text-base font-semibold tracking-tight text-neutral-900">{{ $title ?? 'Dashboard' }}</p>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-wrap items-center justify-end gap-3 sm:flex-nowrap">
                        <form method="GET" action="{{ route('admin.products.index') }}" class="order-3 w-full sm:order-none sm:w-auto" role="search">
                            <label for="admin-search" class="sr-only">Cari produk</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                    </svg>
                                </span>
                                <input
                                    id="admin-search"
                                    type="search"
                                    name="q"
                                    placeholder="Cari produk..."
                                    class="w-full rounded-xl border border-neutral-200 bg-neutral-50 py-2 pl-9 pr-3 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-indigo-400 focus:bg-white focus:outline-none sm:w-60"
                                >
                            </div>
                        </form>

                        <div class="flex items-center gap-3">
                            <div class="hidden text-right md:block">
                                <p class="max-w-44 truncate text-sm font-semibold text-neutral-900">{{ $adminUser?->name }}</p>
                                <p class="max-w-44 truncate text-xs text-neutral-500">{{ $adminUser?->email }}</p>
                            </div>
                            <span aria-hidden="true" class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                                {{ $initials ?: 'A' }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-xl border border-neutral-200 px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-8 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-6xl">
                    @if (session('status'))
                        <p class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </p>
                    @endif

                    @if (session('error'))
                        <p class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                            {{ session('error') }}
                        </p>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
