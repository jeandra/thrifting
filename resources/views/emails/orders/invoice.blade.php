<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice Pesanan</title>
</head>
<body class="font-normal text-gray-700 max-w-2xl mx-auto p-6">
    <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold tracking-tight mb-6">Invoice Pesanan</h1>

        <p class="text-neutral-600 mb-4">
            Invoice pesanan <span class="font-semibold">INV-{{ $order->order_number }}</span>
            <span class="text-sm text-neutral-500">dibuat {{ $order->created_at?->format('d/m/Y') }}</span>
        </p>

        <table class="w-full text-left text-sm border border-neutral-300 rounded-lg overflow-hidden">
            <thead class="border-b border-neutral-200 text-xs uppercase tracking-wide text-neutral-500">
                <tr>
                    <th class="px-3 py-2 font-semibold">Produk</th>
                    <th class="px-3 py-2 text-right font-semibold">Harga</th>
                    <th class="px-3 py-2 text-right font-semibold">Jumlah</th>
                    <th class="px-3 py-2 text-right font-semibold">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $item->product_name }}</td>
                        <td class="px-3 py-3 text-right"><x-price :amount="$item->unit_price" /></td>
                        <td class="px-3 py-3 text-right">{{ $item->quantity }}</td>
                        <td class="px-3 py-3 text-right"><x-price :amount="$item->line_total" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <dl class="mt-6 grid grid-cols-2 gap-2 text-sm">
            <div>
                <dt class="text-neutral-600">Subtotal</dt>
                <dd><x-price :amount="$order->subtotal" /></dd>
            </div>
            <div>
                <dt class="text-neutral-600">Ongkos kirim</dt>
                <dd><x-price :amount="$order->shipping_cost" /></dd>
            </div>
            <div class="border-t border-neutral-200 pt-2 font-semibold">
                <dt>Total</dt>
                <dd><x-price :amount="$order->total" /></dd>
            </div>
        </dl>

        <p class="mt-6 text-xs text-neutral-500">
            Invoice ini dibuat dari data pesanan yang tersimpan. Status pembayaran mengikuti notifikasi resmi Midtrans.
        </p>
    </div>
</body>
</html>
