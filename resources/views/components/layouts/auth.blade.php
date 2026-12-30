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
<body class="flex min-h-screen items-center justify-center bg-white px-4 py-12 text-neutral-900 antialiased">
    <main class="w-full max-w-md">
        <a href="{{ route('home') }}" class="text-sm font-semibold uppercase tracking-[0.2em]">
            {{ config('app.name') }}
        </a>

        <div class="mt-8">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
