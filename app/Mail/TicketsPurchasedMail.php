<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use App\Models\PurchasedTicket;

class TicketsPurchasedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The purchased tickets data.
     *
     * @var array
     */
    public $tickets;

    /**
     * The order instance.
     *
     * @var Order
     */
    public $order;

    /**
     * Create a new message instance.
     *
     * @param array $tickets
     * @param Order $order
     * @return void
     */
    public function __construct(array $tickets, Order $order)
    {
        $this->tickets = $tickets;
        $this->order = $order;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope(): Envelope
    {
        $eventName = $this->order->event->nombre;

        return new Envelope(
            subject: 'Tus entradas para el evento: ' . $eventName,
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content(): Content
    {
        return new Content(
            // ✅ AJUSTE CLAVE: El nombre de la vista ahora es 'emails.tickets_purchased'
            // para que coincida con el nombre de tu archivo `tickets_purchased.blade.php`.
            view: 'emails.tickets_purchased',
            with: [
                'tickets' => $this->tickets,
                'order' => $this->order,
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
        // ✅ EXPLICACIÓN: Como estamos incrustando el QR directamente en la vista con `$message->embed()`,
        // no es necesario adjuntarlo aquí. Esto asegura que la imagen se vea siempre.
        return [];
    }
}
