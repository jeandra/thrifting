<x-layouts.account title="Alamat">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight">Alamat</h1>

        <a href="{{ route('account.addresses.create') }}" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Tambah alamat
        </a>
    </div>

    @if ($addresses->isEmpty())
        <p class="mt-8 rounded-lg border border-dashed border-neutral-300 p-6 text-sm text-neutral-600">
            Belum ada alamat tersimpan. Tambahkan alamat pengiriman supaya checkout lebih cepat.
        </p>
    @else
        <ul class="mt-8 space-y-4">
            @foreach ($addresses as $address)
                <li class="rounded-lg border border-neutral-200 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold">
                                @if ($address->is_default)
                                    <span class="mr-2 rounded bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">Utama</span>
                                @endif
                                {{ $address->label ?: 'Alamat' }} — {{ $address->recipient_name }}
                            </p>
                            <p class="mt-1 text-sm text-neutral-600">{{ $address->phone }}</p>
                            <p class="mt-1 text-sm text-neutral-600">
                                {{ $address->line1 }}@if ($address->line2), {{ $address->line2 }}@endif,
                                {{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3 text-sm">
                            <a href="{{ route('account.addresses.edit', $address) }}" class="underline">Ubah</a>

                            <form method="POST" action="{{ route('account.addresses.destroy', $address) }}">
                                @csrf
                                @method('delete')
                                <button type="submit" class="underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.account>
