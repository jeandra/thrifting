<x-layouts.storefront
    title="Hubungi Kami"
    description="Hubungi kami untuk pertanyaan ukuran, kondisi produk, atau status pesanan."
>
    <h1 class="text-3xl font-semibold tracking-tight">Hubungi Kami</h1>
    <p class="mt-2 max-w-xl text-sm leading-relaxed text-neutral-600">
        Ada pertanyaan soal ukuran, kondisi barang, atau pesanan? Kirim pesan lewat formulir ini.
        Kami membalas pada hari kerja, biasanya dalam 1 hari.
    </p>

    @if (session('status'))
        <p class="mt-6 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('contact.store') }}" class="mt-8 max-w-xl space-y-4">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form-field name="name" label="Nama" required autocomplete="name" />
            <x-form-field name="email" label="Email" type="email" required autocomplete="email" />
        </div>

        <x-form-field name="subject" label="Subjek" required />

        <div>
            <label for="field-message" class="block text-sm font-medium text-neutral-800">Pesan</label>
            <textarea
                id="field-message"
                name="message"
                rows="6"
                required
                @class([
                    'mt-1 w-full rounded-md border px-3 py-2 text-sm focus:outline-none',
                    'border-red-400 focus:border-red-600' => $errors->has('message'),
                    'border-neutral-300 focus:border-neutral-900' => ! $errors->has('message'),
                ])
            >{{ old('message') }}</textarea>

            @error('message')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Kirim pesan
        </button>
    </form>

    <p class="mt-8 text-sm text-neutral-600">
        Sebelum bertanya, cek dulu
        <a href="{{ route('policies.show', 'shipping') }}" class="underline">kebijakan pengiriman</a>
        dan
        <a href="{{ route('policies.show', 'refund') }}" class="underline">pengembalian</a>.
    </p>
</x-layouts.storefront>
