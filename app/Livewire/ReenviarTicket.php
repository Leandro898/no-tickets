<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\PurchasedTicket;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketsResendMail;
// Ya no necesitamos esta fachada
// use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ReenviarTicket extends Component
{
    public int $ticketId;
    public bool $enviando = false;

    public function mount(int $ticketId)
    {
        $this->ticketId = $ticketId;
    }

    public function reenviar()
    {
        // Evita dobles envíos
        if ($this->enviando) {
            return;
        }
        $this->enviando = true;

        $ticket = PurchasedTicket::find($this->ticketId);
        $order = $ticket?->order;
        $email = $order?->buyer_email;

        if (! $ticket || ! $email || ! $order) {
            // Error de reenvío
            $this->js('window.dispatchEvent(new CustomEvent("toast", { detail: { title: "Error", message: "No se pudo reenviar.", type: "error" } }))');
        } else {
            $qrs = [];

            // ✅ SOLUCIÓN FINAL: Creamos una nueva instancia de la clase Generator
            // Esto evita por completo el contenedor de servicios de Laravel
            $qrCodeGenerator = new \SimpleSoftwareIO\QrCode\Generator;

            foreach ($order->purchasedTickets as $ticket) {
                $qrs[$ticket->id] = $qrCodeGenerator->size(300)->format('png')->toDataUrl($ticket->short_code);
            }

            // Ahora pasamos el objeto de la orden Y los QRs ya generados
            Mail::to($email)
                ->send(new TicketsResendMail($order, $qrs));

            // Notifica éxito
            $this->js('window.dispatchEvent(new CustomEvent("toast", { detail: { title: "¡Listo!", message: "Entrada reenviada correctamente.", type: "success" } }))');
        }

        $this->enviando = false;
    }

    public function render()
    {
        return view('livewire.reenviar-ticket');
    }
}
