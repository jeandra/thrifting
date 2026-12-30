<?php

namespace App\Console\Commands;

use App\Actions\Payments\HandleMidtransNotification;
use App\Models\Order;
use App\Services\Payments\MidtransSignatureVerifier;
use Illuminate\Console\Command;

class SimulateMidtransWebhook extends Command
{
    protected $signature = 'debug:webhook-settlement {order_id=1}';

    protected $description = 'Simulasi Midtrans webhook settlement untuk test lokal';

    public function __construct(
        private readonly HandleMidtransNotification $handler,
        private readonly MidtransSignatureVerifier $verifier,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $orderId = (int) $this->argument('order_id');
        $order = Order::findOrFail($orderId);

        $this->line("Order: {$order->order_number}");
        $this->line("Current Status: {$order->status->value}");

        $payload = [
            'transaction_time' => now()->toDateTimeString(),
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'transaction_id' => 'txn-' . uniqid(),
            'status_message' => 'Success',
            'fraud_status' => 'accept',
            'order_id' => $order->order_number,
            'gross_amount' => (string) $order->total,
            'currency' => 'IDR',
            'payment_type' => 'qris',
            'signature_key' => '',
        ];

        // Hitung signature
        $signatureString = $order->order_number . $payload['status_code'] . (string) $order->total . config('midtrans.server_key');
        $payload['signature_key'] = hash('sha512', $signatureString);

        $this->line('');
        $this->line('=== Payload ===');
        $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        try {
            $payment = $this->handler->handle($payload);

            $this->line('');
            $this->line('=== Result ===');
            $this->line("Payment Status: {$payment->status->value}");
            $this->line("Order Status: {$payment->order->status->value}");
            $this->info('Webhook settlement simulasi berhasil!');
            return 0;
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }
}
