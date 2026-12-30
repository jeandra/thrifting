<x-layouts.auth title="Konfirmasi password">
    <h1 class="text-2xl font-semibold tracking-tight">Konfirmasi password</h1>
    <p class="mt-2 text-sm text-neutral-600">
        Demi keamanan, masukkan kembali password akun Anda sebelum melanjutkan.
    </p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field name="password" label="Password" type="password" required autocomplete="current-password" />

        <button type="submit" class="w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Konfirmasi
        </button>
    </form>
</x-layouts.auth>
