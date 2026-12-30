<x-layouts.auth title="Daftar">
    <h1 class="text-2xl font-semibold tracking-tight">Daftar</h1>
    <p class="mt-2 text-sm text-neutral-600">Buat akun untuk checkout, menyimpan alamat, dan melacak pesanan.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field name="name" label="Nama lengkap" required autocomplete="name" />

        <x-form-field name="email" label="Email" type="email" required autocomplete="email" />

        <x-form-field name="password" label="Password (minimal 8 karakter)" type="password" required autocomplete="new-password" />

        <x-form-field name="password_confirmation" label="Ulangi password" type="password" required autocomplete="new-password" />

        <button type="submit" class="w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Daftar
        </button>
    </form>

    <p class="mt-6 text-sm text-neutral-600">
        Sudah punya akun? <a href="{{ route('login') }}" class="underline">Masuk</a>
    </p>
</x-layouts.auth>
