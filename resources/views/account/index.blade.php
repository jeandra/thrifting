<x-layouts.account title="Akun">
    <h1 class="text-2xl font-semibold tracking-tight">Halo, {{ $user->name }}</h1>
    <p class="mt-2 text-sm text-neutral-600">{{ $user->email }}</p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('account.orders.index') }}" class="rounded-lg border border-neutral-200 p-5 hover:border-neutral-900">
            <h2 class="text-sm font-semibold">Pesanan</h2>
            <p class="mt-1 text-sm text-neutral-600">Lihat status pembayaran, pengiriman, dan nomor resi.</p>
        </a>

        <a href="{{ route('account.profile.edit') }}" class="rounded-lg border border-neutral-200 p-5 hover:border-neutral-900">
            <h2 class="text-sm font-semibold">Profil</h2>
            <p class="mt-1 text-sm text-neutral-600">Ubah nama dan email akun.</p>
        </a>

        <a href="{{ route('account.addresses.index') }}" class="rounded-lg border border-neutral-200 p-5 hover:border-neutral-900">
            <h2 class="text-sm font-semibold">Alamat</h2>
            <p class="mt-1 text-sm text-neutral-600">Simpan alamat pengiriman untuk checkout.</p>
        </a>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-8">
        @csrf
        <button type="submit" class="rounded-md border border-neutral-300 px-4 py-2 text-sm hover:border-neutral-900">
            Keluar
        </button>
    </form>
</x-layouts.account>
