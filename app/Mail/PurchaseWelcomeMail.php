<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class PurchaseWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param Order $order
     * @param string $resetUrl
     */
    public function __construct(
        public Order $order,
        public string $resetUrl
    ) {}

    /**
     * Define el sobre del mensaje (asunto, remitente).
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '¡Bienvenido a ' . config('app.name') . '! 🎉',
        );
    }

    /**
     * Define el contenido del mensaje (vista).
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.purchase_welcome',
        );
    }

    /**
     * Define los adjuntos del mensaje.
     * Aquí es donde la magia ocurre. Iteramos sobre los tickets comprados y los adjuntamos.
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        foreach ($this->order->purchasedTickets as $ticket) {
            // Construimos el nombre de fichero a partir de short_code
            $filename = "entrada-{$ticket->short_code}.pdf";
            $filePath = storage_path("app/private/tickets/{$filename}");

            Log::info("PurchaseWelcomeMail va a adjuntar: {$filePath}");

            if (is_file($filePath) && is_readable($filePath)) {
                $attachments[] = Attachment::fromPath($filePath)
                    ->as($filename)
                    ->withMime('application/pdf');
            } else {
                Log::warning("No pude adjuntar el PDF: {$filePath}");
            }
        }

        return $attachments;
    }
}
