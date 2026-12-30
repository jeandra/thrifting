<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\PaymentEvent;
use Illuminate\Console\Command;

class DebugPayment extends Command
{
    protected $signature = 'debug:payment';

    public function handle(): int
    {
        $order = Order::latest()->first();
        
        $this->line('=== Order ===');
        $this->line('ID: ' . $order->id);
        $this->line('Number: ' . $order->order_number);
        $this->line('Status: ' . $order->status->value);
        $this->line('Payment Status: ' . $order->payment_status->value);
        
        $payment = $order->payment;
        if ($payment) {
            $this->line('');
            $this->line('=== Payment ===');
            $this->line('ID: ' . $payment->id);
            $this->line('Gateway Order ID: ' . $payment->gateway_order_id);
            $this->line('Snap Token: ' . ($payment->snap_token ? 'YES' : 'NO'));
            $this->line('Status: ' . $payment->status->value);
            $this->line('Attempt: ' . $payment->attempt);
        }
        
        $events = PaymentEvent::latest()->take(5)->get();
        if ($events->isNotEmpty()) {
            $this->line('');
            $this->line('=== Recent Payment Events ===');
            foreach ($events as $event) {
                $this->line($event->created_at . ' - ' . $event->type . ' - ' . $event->gateway_response_status);
            }
        } else {
            $this->line('');
            $this->line('NO PAYMENT EVENTS');
        }
        
        return 0;
    }
}
