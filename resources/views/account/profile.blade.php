<x-layouts.account title="Profil">
    <h1 class="text-2xl font-semibold tracking-tight">Profil</h1>

    <form method="POST" action="{{ route('account.profile.update') }}" class="mt-6 max-w-md space-y-4">
        @csrf
        @method('patch')

        <x-form-field name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />

        <x-form-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="email" />

        <p class="text-sm text-neutral-600">
            Mengubah email akan membuat status verifikasi email perlu diperbarui.
        </p>

        <button type="submit" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Simpan profil
        </button>
    </form>
</x-layouts.account>
