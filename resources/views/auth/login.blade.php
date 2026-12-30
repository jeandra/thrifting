<x-layouts.auth title="Masuk">
    <h1 class="text-2xl font-semibold tracking-tight">Masuk</h1>
    <p class="mt-2 text-sm text-neutral-600">Masuk untuk melanjutkan ke akun dan pesananmu.</p>

    @if (session('status'))
        <p class="mt-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field name="email" label="Email" type="email" required autocomplete="username" />

        <x-form-field name="password" label="Password" type="password" required autocomplete="current-password" />

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="rounded border-neutral-300">
            <span>Ingat saya</span>
        </label>

        <button type="submit" class="w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Masuk
        </button>
    </form>

    <p class="mt-6 flex flex-wrap gap-x-4 gap-y-1 text-sm text-neutral-600">
        <a href="{{ route('password.request') }}" class="underline">Lupa password?</a>
        <a href="{{ route('register') }}" class="underline">Belum punya akun? Daftar</a>
    </p>
</x-layouts.auth>
