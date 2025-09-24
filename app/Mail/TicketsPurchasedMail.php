<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use App\Models\Ticket;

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
     * Create a new message instance.
     *
     * @param array $tickets
     * @return void
     */
    public function __construct(array $tickets)
    {
        $this->tickets = $tickets;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope(): Envelope
    {
        // Como pasamos un array de tickets, asumimos que el primer ticket
        // tiene la informacion del evento.
        $eventName = $this->tickets[0]['nombre_evento'];

        return new Envelope(
            subject: 'Tus entradas para el evento ' . $eventName,
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content(): Content
    {
        // Pasa el array de datos de tickets a la vista del correo
        return new Content(
            view: 'emails.tickets_purchased',
            with: [
                'tickets' => $this->tickets,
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
        // Se ha eliminado la logica de adjuntar PDFs
        // Ahora el correo se enviara solo como HTML
        return [];
    }
}
