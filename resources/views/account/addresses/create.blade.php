<x-layouts.account title="Tambah alamat">
    <h1 class="text-2xl font-semibold tracking-tight">Tambah alamat</h1>

    @include('account.addresses._form', [
        'address' => $address,
        'action' => route('account.addresses.store'),
        'method' => 'POST',
    ])
</x-layouts.account>
