<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderPendingConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function build(): Mailable
    {
        return $this->subject('Pesanan '.$this->order->order_number.' Menunggu Pembayaran')
            ->view('emails.orders.pending_confirmation')
            ->with(['order' => $this->order]);
    }
}
