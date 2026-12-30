<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Dibuat</title>
</head>
<body class="font-normal text-gray-700 max-w-2xl mx-auto p-6">
    <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold tracking-tight mb-6">Pesanan Dibuat</h1>

        <p class="text-neutral-600 mb-4">
            Terima kasih sudah berbelanja! Pesanan <span class="font-semibold">{{ $order->order_number }}</span>
            <span class="font-medium">{{ $order->payment_status->label() }}</span> telah dibuat.
        </p>

        <p class="text-neutral-600">
            Item pesanan ini dikunci untukmu selama 30 menit sejak pesanan dibuat. Kalau pembayaran belum selesai
            dalam waktu itu, pesanan dibatalkan otomatis dan stoknya kembali tersedia.
        </p>

        <p class="mt-4 text-sm text-neutral-500">
            Segera lakukan pembayaran melalui halaman pembayaran di akunmu.
        </p>

        <a href="{{ route('checkout.pay', $order) }}"
           class="mt-6 rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800">
            Buka Halaman Pembayaran
        </a>
    </div>
</body>
</html>
