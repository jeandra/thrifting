<x-layouts.admin title="Pelanggan">
    <h1 class="text-2xl font-semibold">Pelanggan</h1>
    <form method="GET" class="mt-4">
        <label class="text-sm">Cari <input name="q" value="{{ $q }}" class="rounded border px-2 py-1"></label>
    </form>
    <table class="mt-6 w-full text-left text-sm">
        <thead><tr><th>Nama</th><th>Email</th><th>Pesanan</th><th>Total dibayar</th></tr></thead>
        <tbody>
        @forelse ($customers as $customer)
            <tr><td>{{ $customer->name }}</td><td>{{ $customer->email }}</td><td>{{ $customer->orders_count }}</td><td>Rp {{ number_format((int) ($customer->paid_total ?? 0), 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="4">Tidak ada pelanggan.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $customers->links() }}
</x-layouts.admin>
