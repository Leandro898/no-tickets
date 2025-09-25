<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketsResendMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The order instance.
     *
     * @var \App\Models\Order
     */
    public $order;

    /**
     * The QR codes array.
     *
     * @var array
     */
    public $qrs;

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, array $qrs)
    {
        $this->order = $order;
        $this->qrs = $qrs;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reenvío de tus entradas para el evento ' . $this->order->event->nombre,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // El mailable ahora solo pasa los datos que recibió.
        // La lógica de generación de QRs se movió a Livewire.
        return new Content(
            view: 'emails.tickets_resend',
            with: [
                'order' => $this->order,
                'qrs' => $this->qrs, // Usa los QRs que ya fueron generados
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
