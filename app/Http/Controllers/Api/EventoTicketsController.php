<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evento;
use App\Models\PurchasedTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EventoTicketsController extends Controller
{
    public function getTicketsForScanner(Evento $evento)
    {
        // Lógica de autorización: Asegurarse de que el usuario autenticado es el organizador del evento.
        // Esto es crucial por seguridad.
        if (Auth::id() !== $evento->organizador_id) {
            return response()->json(['error' => 'No autorizado para acceder a este evento.'], 403);
        }

        // Obtenemos solo los datos estrictamente necesarios para el escáner.
        $tickets = $evento->purchasedTickets()->get([
            'unique_code',
            'short_code',
            'status',
            'buyer_name',
            'ticket_type',
            'dni',
            // Podemos añadir más campos si son necesarios para la validación o visualización offline.
        ]);

        return response()->json($tickets);
    }

    public function syncScans(Request $request)
    {
        $request->validate([
            'scans' => 'required|array',
            'scans.*.unique_code' => 'required|string',
            'scans.*.status' => 'required|string|in:scanned,invalid', // Assuming 'scanned' is the status to update to
            'scans.*.scan_date' => 'required|date',
            // Add other fields if necessary for conflict resolution or more detailed updates
        ]);

        $scans = $request->input('scans');
        $updatedCount = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($scans as $scan) {
                $ticket = PurchasedTicket::where('unique_code', $scan['unique_code'])->first();

                if (!$ticket) {
                    $errors[] = ['unique_code' => $scan['unique_code'], 'error' => 'Ticket not found'];
                    continue;
                }

                // Authorization check: Ensure the user owns the event this ticket belongs to
                // This assumes PurchasedTicket has a relationship to Evento, and Evento to User
                if (Auth::id() !== $ticket->evento->organizador_id) {
                    $errors[] = ['unique_code' => $scan['unique_code'], 'error' => 'Unauthorized to update this ticket'];
                    continue;
                }

                // Only update if the status is different or scan_date is newer (for conflict resolution)
                // For simplicity, we'll just update if status is not already 'scanned'
                if ($ticket->status !== $scan['status']) {
                    $ticket->status = $scan['status'];
                    $ticket->scan_date = $scan['scan_date'];
                    // Optionally, add scan_by_user_id
                    // $ticket->scan_by_user_id = Auth::id();
                    $ticket->save();
                    $updatedCount++;
                }
            }

            DB::commit();
            return response()->json(['message' => 'Scans synchronized successfully', 'updated_count' => $updatedCount, 'errors' => $errors]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Synchronization failed', 'error' => $e->getMessage(), 'errors' => $errors], 500);
        }
    }
}
