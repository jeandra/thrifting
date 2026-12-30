<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderInvoice extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function build(): Mailable
    {
        return $this->subject('Invoice Pesanan '.$this->order->order_number)
            ->view('emails.orders.invoice')
            ->with(['order' => $this->order]);
    }
}
