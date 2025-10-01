<?php

namespace App\Http\Controllers;

use App\Models\PurchasedTicket;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log; // 💡 ¡CLAVE! Importar la Facade de Log

class TicketPdfController extends Controller
{
    public function download(PurchasedTicket $ticket)
    {
        // 🚨 LOG DE CONFIRMACIÓN: Se está llamando a la descarga
        Log::info('PDF_LOG_CHECK: Se ha invocado TicketPdfController@download para Ticket ID: ' . $ticket->id);

        // Aseguramos relaciones
        $ticket->loadMissing(['order.event']);

        // Solo el comprador puede descargar
        if (!$ticket->order || $ticket->order->buyer_email !== Auth::user()->email) {
            abort(403, 'No tenés permiso para ver este ticket.');
        }

        // Generamos PDF
        $pdf = Pdf::loadView('tickets.pdf', ['ticket' => $ticket])
            ->setPaper('a4', 'portrait');

        // Descargar PDF
        return $pdf->download('entrada-' . $ticket->short_code . '.pdf');
    }

    // --- Nuevo método para visualizar en navegador ---
    public function view(PurchasedTicket $ticket)
    {
        // 🚨 LOG DE CONFIRMACIÓN: Se está llamando al stream
        Log::info('PDF_LOG_CHECK: Se ha invocado TicketPdfController@view para Ticket ID: ' . $ticket->id);

        $ticket->loadMissing(['order.event']);

        // Solo el comprador puede ver
        if (!$ticket->order || $ticket->order->buyer_email !== Auth::user()->email) {
            abort(403, 'No tenés permiso para ver este ticket.');
        }

        // Generamos PDF
        $pdf = Pdf::loadView('tickets.pdf', ['ticket' => $ticket])
            ->setPaper('a4', 'portrait');

        // Mostrar PDF en el navegador
        return $pdf->stream('entrada-' . $ticket->short_code . '.pdf');
    }
}
