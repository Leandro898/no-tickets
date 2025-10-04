<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\PurchasedTicket;
use Illuminate\Support\Facades\Log;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class InvitacionEnviada extends Mailable
{
    use Queueable, SerializesModels;

    public $invitacion;
    public $qrCodeData;

    public function __construct(PurchasedTicket $invitacion)
    {
        $this->invitacion = $invitacion;
        $this->qrCodeData = (string) QrCode::format('png')
            ->size(250)
            ->generate(route('tickets.validate', ['code' => $invitacion->unique_code]));

        Log::info('InvitacionEnviada Mailable CONSTRUIDO para el ticket ID: ' . $invitacion->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '¡Tu invitación para el evento: ' . $this->invitacion->evento->nombre . '!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitacion',
            with: [
                'invitacion' => $this->invitacion,
                'qrCodeData' => $this->qrCodeData,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     * * NOTA CLAVE: Eliminamos la lógica de Pdf::loadView() que estaba causando el adjunto automático
     * por parte del paquete DomPDF.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        Log::info('InvitacionEnviada Mailable: attachments() ejecutado. Se espera [0] adjuntos.');

        // 🚀 ESTE ES EL CÓDIGO FINAL. Retorna un array vacío para NO ADJUNTAR NADA.
        return [];
    }

    // 🛑 IMPORTANTE: Asegúrate de que el método public function build() NO exista en este archivo.
}
