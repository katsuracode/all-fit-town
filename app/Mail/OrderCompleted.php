<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderCompleted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {
        $this->order->loadMissing(['user', 'items.brand']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "【ALL FIT TOWN】ご注文ありがとうございます（注文番号：{$this->order->order_number}）",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.orders.completed',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
