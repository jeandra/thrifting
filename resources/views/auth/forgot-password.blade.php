<x-layouts.auth title="Lupa password">
    <h1 class="text-2xl font-semibold tracking-tight">Lupa password</h1>
    <p class="mt-2 text-sm text-neutral-600">Masukkan email akunmu, kami kirim tautan untuk mengatur password baru.</p>

    @if (session('status'))
        <p class="mt-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field name="email" label="Email" type="email" required autocomplete="email" />

        <button type="submit" class="w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Kirim tautan reset
        </button>
    </form>

    <p class="mt-6 text-sm text-neutral-600">
        <a href="{{ route('login') }}" class="underline">Kembali ke halaman masuk</a>
    </p>
</x-layouts.auth>
