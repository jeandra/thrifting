<x-layouts.admin title="Keamanan">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Keamanan akun admin</h1>
            <p class="mt-1 text-sm text-neutral-600">
                Autentikasi dua faktor (TOTP) wajib aktif sebelum area admin bisa diakses.
            </p>
        </div>

        @if ($confirmed)
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">2FA aktif</span>
        @elseif ($manualSecret)
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu konfirmasi</span>
        @else
            <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-800">2FA belum aktif</span>
        @endif
    </div>

    <div class="mt-6 space-y-6">
        @if (! $manualSecret)
            <section class="rounded-2xl border border-neutral-200/70 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-indigo-600 text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7.5 3v5.25c0 4.5-3 8.25-7.5 9.75-4.5-1.5-7.5-5.25-7.5-9.75V6L12 3zm-3.75 8.25L10.5 13.5l3.75-3.75" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-semibold tracking-tight">1. Aktifkan 2FA</h2>
                        <p class="mt-2 text-sm text-neutral-600">
                            Anda akan mendapatkan QR code untuk dipindai dengan Google Authenticator, Authy, atau aplikasi TOTP lain.
                        </p>

                        <form method="POST" action="{{ route('admin.security.enable') }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                                Aktifkan 2FA
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        @endif

        @if ($manualSecret && ! $confirmed)
            <section class="rounded-2xl border border-neutral-200/70 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold tracking-tight">2. Scan QR code</h2>
                <p class="mt-2 text-sm text-neutral-600">
                    Scan QR code di bawah ini, atau masukkan secret manual ke aplikasi authenticator.
                </p>

                <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-start">
                    @if ($qrCodeSvg)
                        <div class="inline-flex shrink-0 rounded-2xl border border-neutral-200 bg-white p-4 shadow-sm" aria-label="QR code 2FA">
                            {!! $qrCodeSvg !!}
                        </div>
                    @endif

                    <div class="min-w-0 text-sm">
                        <p class="font-medium text-neutral-800">Secret manual</p>
                        <code class="mt-2 inline-block break-all rounded-xl bg-indigo-50 px-3 py-2 font-mono text-sm text-indigo-900">{{ $manualSecret }}</code>
                        <p class="mt-3 text-xs leading-relaxed text-neutral-500">
                            Masukkan kode 6 digit yang muncul di aplikasi authenticator untuk menyelesaikan aktivasi.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.security.confirm') }}" class="mt-5 flex max-w-md flex-wrap items-end gap-3">
                    @csrf
                    <label class="min-w-40 flex-1 text-sm">
                        <span class="block font-medium text-neutral-800">Kode 6 digit</span>
                        <input
                            type="text"
                            name="code"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="10"
                            required
                            @class([
                                'mt-1 w-full rounded-xl border px-3 py-2 font-mono text-sm focus:outline-none',
                                'border-rose-400 focus:border-rose-500' => $errors->has('code'),
                                'border-neutral-300 focus:border-indigo-500' => ! $errors->has('code'),
                            ])
                        >
                    </label>
                    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                        Konfirmasi
                    </button>
                </form>

                @error('code')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </section>
        @endif

        @if ($confirmed)
            <section class="rounded-2xl border border-neutral-200/70 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold tracking-tight">Recovery codes</h2>
                <p class="mt-2 text-sm text-neutral-600">
                    Simpan kode berikut di tempat aman. Setiap kode hanya bisa dipakai sekali jika Anda kehilangan akses ke aplikasi authenticator.
                </p>

                <ul class="mt-5 grid gap-2 font-mono text-sm sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($recoveryCodes as $recoveryCode)
                        <li class="rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-neutral-800">{{ $recoveryCode }}</li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('admin.security.recovery-codes') }}" class="mt-5"
                      onsubmit="return confirm('Buat ulang semua recovery code? Kode lama tidak akan berlaku lagi.');">
                    @csrf
                    <button type="submit" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                        Buat ulang recovery codes
                    </button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.admin>
