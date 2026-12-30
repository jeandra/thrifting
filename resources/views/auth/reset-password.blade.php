<x-layouts.auth title="Atur password baru">
    <h1 class="text-2xl font-semibold tracking-tight">Atur password baru</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form-field name="email" label="Email" type="email" :value="$request->email" required autocomplete="email" />

        <x-form-field name="password" label="Password baru (minimal 8 karakter)" type="password" required autocomplete="new-password" />

        <x-form-field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />

        <button type="submit" class="w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Simpan password
        </button>
    </form>
</x-layouts.auth>
