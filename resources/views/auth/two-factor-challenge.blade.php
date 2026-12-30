<x-layouts.auth title="Verifikasi dua langkah">
    <h1 class="text-2xl font-semibold tracking-tight">Verifikasi dua langkah</h1>
    <p class="mt-2 text-sm text-neutral-600">
        Masukkan kode 6 digit dari aplikasi authenticator Anda, atau gunakan salah satu recovery code.
    </p>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field name="code" label="Kode authenticator" type="text" required autocomplete="one-time-code" placeholder="123456" />

        <button type="submit" class="w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Verifikasi
        </button>
    </form>

    <div class="my-6 flex items-center gap-3 text-xs uppercase tracking-wide text-neutral-400">
        <span class="h-px flex-1 bg-neutral-200"></span>
        <span>atau</span>
        <span class="h-px flex-1 bg-neutral-200"></span>
    </div>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
        @csrf

        <x-form-field name="recovery_code" label="Recovery code" type="text" autocomplete="off" placeholder="XXXX-XXXX" />

        <button type="submit" class="w-full rounded-md border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50">
            Pakai recovery code
        </button>
    </form>
</x-layouts.auth>
