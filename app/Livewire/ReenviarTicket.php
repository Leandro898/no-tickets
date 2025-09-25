<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\PurchasedTicket;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketsResendMail;
use App\Models\Order;
use Illuminate\Support\Facades\Storage;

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
        if ($this->enviando) {
            return;
        }

        $this->enviando = true;

        $purchasedTicket = PurchasedTicket::find($this->ticketId);

        if (!$purchasedTicket || !$purchasedTicket->order_id) {
            $this->enviando = false;
            $this->js('window.dispatchEvent(new CustomEvent("toast", { detail: { title: "Error", message: "El ticket no existe o no tiene una orden asociada.", type: "error" } }))');
            return;
        }

        $orderId = $purchasedTicket->order_id;

        $order = Order::find($orderId);

        if (!$order || !$order->buyer_email) {
            $this->enviando = false;
            $this->js('window.dispatchEvent(new CustomEvent("toast", { detail: { title: "Error", message: "No se encontró la orden o el email del comprador.", type: "error" } }))');
            return;
        }

        $ticketsDeLaOrden = PurchasedTicket::where('order_id', $order->id)->get();

        $qrs = [];

        if ($ticketsDeLaOrden->isNotEmpty()) {
            foreach ($ticketsDeLaOrden as $ticket) {
                // ✅ CAMBIO CLAVE: OBTENEMOS LA URL PÚBLICA DE LA IMAGEN QR YA EXISTENTE
                $qrs[$ticket->id] = Storage::disk('public')->url($ticket->qr_path);
            }

            Mail::to($order->buyer_email)
                ->send(new TicketsResendMail($order, $qrs));

            $this->js('window.dispatchEvent(new CustomEvent("toast", { detail: { title: "¡Listo!", message: "Entrada reenviada correctamente.", type: "success" } }))');
        } else {
            $this->enviando = false;
            $this->js('window.dispatchEvent(new CustomEvent("toast", { detail: { title: "Error", message: "No se encontraron entradas asociadas a esta orden.", type: "error" } }))');
        }

        $this->enviando = false;
    }

    public function render()
    {
        return view('livewire.reenviar-ticket');
    }
}
