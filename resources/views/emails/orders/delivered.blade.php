<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device=device-width, initial-scale=1">
    <title>Pesanan Diterima</title>
</head>
<body class="font-normal text-gray-700 max-w-2xl mx-auto p-6">
    <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold tracking-tight mb-6">Pesanan Diterima</h1>

        <p class="text-neutral-600 mb-4">
            Terima kasih sudah berbelanja! Pesanan <span class="font-semibold">{{ $order->order_number }}</span>
            <span class="font-medium">{{ $order->payment_status->label() }}</span> telah diterima.
        </p>

        <p class="text-neutral-600">
            Pesanan Anda akan segera diproses manual dalam 1–2 hari kerja, lalu nomor resi dikirim ke akunmu.
        </p>

        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-neutral-600">Total</dt>
                <dd class="mt-1 font-semibold"><x-price :amount="$order->total" /></dd>
            </div>
            <div>
                <dt class="text-neutral-600">Dibayar</dt>
                <dd class="mt-1">{{ $order->payment_status->label() }}</dd>
            </div>
            <div>
                <dt class="text-neutral-600">Diterima</dt>
                <dd class="mt-1">{{ $order->delivered_at?->format('d/m/Y H:i') ?? '—' }}</dd>
            </div>
        </dl>

        <p class="mt-8 text-sm text-neutral-500">
            Terima kasih sudah berbelanja di toko kami. Selamat menikmati produk Anda!
        </p>
    </div>
</body>
</html>
