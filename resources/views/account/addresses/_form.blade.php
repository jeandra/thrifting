@props(['address', 'action', 'method' => 'POST'])

<form method="POST" action="{{ $action }}" class="mt-6 max-w-xl space-y-4">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-form-field name="label" label="Label (misal Rumah, Kantor)" :value="$address->label" autocomplete="off" />
        <x-form-field name="recipient_name" label="Nama penerima" :value="$address->recipient_name" required autocomplete="name" />
    </div>

    <x-form-field name="phone" label="Nomor telepon" :value="$address->phone" required autocomplete="tel" placeholder="081234567890" />

    <x-form-field name="line1" label="Alamat" :value="$address->line1" required autocomplete="address-line1" />
    <x-form-field name="line2" label="Detail alamat (opsional)" :value="$address->line2" autocomplete="address-line2" />

    <div class="grid gap-4 sm:grid-cols-3">
        <x-form-field name="city" label="Kota/Kabupaten" :value="$address->city" required autocomplete="address-level2" />
        <x-form-field name="province" label="Provinsi" :value="$address->province" required autocomplete="address-level1" />
        <x-form-field name="postal_code" label="Kode pos" :value="$address->postal_code" required autocomplete="postal-code" />
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_default" value="1" class="rounded border-neutral-300" @checked(old('is_default', $address->is_default))>
        <span>Jadikan alamat utama</span>
    </label>

    <button type="submit" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
        Simpan alamat
    </button>
</form>
