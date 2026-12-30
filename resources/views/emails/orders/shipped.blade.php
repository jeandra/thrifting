<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Dikirim</title>
</head>
<body class="font-normal text-gray-700 max-w-2xl mx-auto p-6">
    <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold tracking-tight mb-6">Pesanan Dikirim</h1>

        <p class="text-neutral-600 mb-4">
            Pesanan <span class="font-semibold">{{ $order->order_number }}</span> baru saja dikirim ke alamat pengirimanmu.
        </p>

        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-neutral-600">Dikirim ke</dt>
                <dd class="mt-1">
                    @if ($order->shippingAddress)
                        {{ $order->shippingAddress->recipient_name }}<br>
                        {{ $order->shippingAddress->line1 }}@if ($order->shippingAddress->line2), {{ $order->shippingAddress->line2 }}@endif<br>
                        {{ $order->shippingAddress->city }}, {{ $order->shippingAddress->province }} {{ $order->shippingAddress->postal_code }}
                    @else
                        Alamat pengiriman tersimpan di detail pesanan.
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-neutral-600">Kurir</dt>
                <dd class="mt-1 font-semibold">{{ $order->shipping_carrier ?: 'Kurir rekanan' }}</dd>
            </div>
            <div>
                <dt class="text-neutral-600">Nomor resi</dt>
                <dd class="mt-1 font-mono font-semibold">{{ $order->tracking_number }}</dd>
            </div>
        </dl>

        <p class="mt-6 text-neutral-600">
            Anda bisa melacak status pengiriman menggunakan nomor resi di atas melalui kanal resmi kurir.
        </p>

        <p class="mt-8 text-sm text-neutral-500">
            Terima kasih sudah berbelanja di toko kami.
        </p>
    </div>
</body>
</html>
