<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderShipped extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function build(): Mailable
    {
        return $this->subject('Pesanan '.$this->order->order_number.' Dikirim')
            ->view('emails.orders.shipped')
            ->with(['order' => $this->order]);
    }
}
