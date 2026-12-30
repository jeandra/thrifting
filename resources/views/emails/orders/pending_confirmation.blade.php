<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Menunggu Pembayaran</title>
</head>
<body class="font-normal text-gray-700 max-w-2xl mx-auto p-6">
    <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold tracking-tight mb-6">Pesanan Menunggu Pembayaran</h1>

        <p class="text-neutral-600 mb-4">
            Pesanan <span class="font-semibold">{{ $order->order_number }}</span> sedang menunggu pembayaran Anda.
        </p>

        <p class="text-neutral-600">
            Item pesanan ini dikunci untukmu selama 30 menit sejak pesanan dibuat. Kalau pembayaran belum selesai
            dalam waktu itu, pesanan dibatalkan otomatis dan stoknya kembali tersedia.
        </p>

        <a href="{{ route('checkout.pay', $order) }}"
           class="mt-4 rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800">
            Lanjutkan Pembayaran
        </a>

        <p class="mt-6 text-sm text-neutral-500">
            Jika Anda sudah melakukan pembayaran, silakan abaikan email ini. Status akan diperbarui otomatis oleh sistem.
        </p>
    </div>
</body>
</html>
