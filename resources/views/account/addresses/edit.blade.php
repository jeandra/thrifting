<x-layouts.account title="Ubah alamat">
    <h1 class="text-2xl font-semibold tracking-tight">Ubah alamat</h1>

    @include('account.addresses._form', [
        'address' => $address,
        'action' => route('account.addresses.update', $address),
        'method' => 'PATCH',
    ])
</x-layouts.account>
