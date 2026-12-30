<x-layouts.storefront title="Pembayaran" :noindex="true">
    <h1 class="text-3xl font-semibold tracking-tight">Pembayaran</h1>

    <p class="mt-2 text-sm text-neutral-600">
        Pesanan <span class="font-semibold text-neutral-900">{{ $order->order_number }}</span> ·
        <x-price :amount="$order->total" />
    </p>

    @if ($error)
        <p class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            {{ $error }}
        </p>
    @endif

    @if ($token)
        <p id="pay-status" class="mt-6 text-sm text-neutral-600" role="status">
            Jendela pembayaran Midtrans akan terbuka. Kalau tidak muncul, tekan tombol di bawah.
        </p>

        <button
            id="pay-button"
            type="button"
            class="mt-4 rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800"
        >
            Buka pembayaran
        </button>

        <p class="mt-6 max-w-prose text-xs text-neutral-600">
            Status pesanan diperbarui dari notifikasi resmi Midtrans, bukan dari hasil jendela pembayaran ini.
            Setelah membayar, buka halaman status pesanan untuk melihat pembaruan.
        </p>

        <script src="{{ $snapScriptUrl }}" data-client-key="{{ $clientKey }}" defer></script>
        <script>
            addEventListener('load', function () {
                var button = document.getElementById('pay-button');
                var status = document.getElementById('pay-status');
                var token = @json($token);
                var successUrl = @json(route('checkout.success', $order));

                var pay = function () {
                    if (! window.snap) {
                        status.textContent = 'Pembayaran belum bisa dibuka. Muat ulang halaman ini untuk mencoba lagi.';
                        return;
                    }

                    window.snap.pay(token, {
                        onSuccess: function () { window.location.assign(successUrl); },
                        onPending: function () { window.location.assign(successUrl); },
                        onError: function () { status.textContent = 'Pembayaran gagal dimulai. Coba lagi atau pilih metode lain.'; },
                        onClose: function () { status.textContent = 'Jendela pembayaran ditutup sebelum selesai. Pesananmu masih menunggu pembayaran.'; }
                    });
                };

                button.addEventListener('click', pay);
                pay();
            });
        </script>
    @else
        <p class="mt-6 max-w-prose text-sm text-neutral-600">
            Pembayaran belum bisa dimulai sekarang. Pesananmu sudah tersimpan dan stoknya dikunci, jadi tidak perlu
            membuat pesanan ulang.
        </p>

        <a href="{{ route('checkout.pay', $order) }}" class="mt-4 inline-block rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800">
            Coba lagi
        </a>
    @endif

    <form method="POST" action="{{ route('checkout.retry', $order) }}" class="mt-6">
        @csrf
        <button type="submit" class="text-sm text-neutral-700 underline hover:text-neutral-900">
            Buat kode pembayaran baru
        </button>
    </form>

    <p class="mt-8 text-sm text-neutral-600">
        Butuh bantuan?
        <a href="{{ route('contact.show') }}" class="underline">Hubungi kami</a>.
    </p>
</x-layouts.storefront>
