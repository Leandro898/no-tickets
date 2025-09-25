<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PurchasedTicket;
use Illuminate\Http\Request;
use MercadoPago\MercadoPagoConfig;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketsPurchasedMail;
use Illuminate\Support\Facades\DB;
use MercadoPago\Client\Payment\PaymentClient;
use Exception;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MercadoPagoController extends Controller
{
    /**
     * @var \MercadoPago\Client\Payment\PaymentClient
     */
    private $paymentClient;

    public function __construct()
    {
        MercadoPagoConfig::setAccessToken(config('services.mercadopago.platform_access_token'));
        $this->paymentClient = new PaymentClient();
    }

    public function handleWebhook(Request $request)
    {
        Log::info('Webhook de Mercado Pago recibido.', $request->all());

        $topic = $request->input('topic');
        $orderId = null;

        if ($topic !== 'payment') {
            Log::info("Webhook de topic '{$topic}' recibido y omitido.", ['id' => $request->input('id')]);
            return response()->json(['status' => 'ok']);
        }

        try {
            DB::transaction(function () use ($request, &$orderId) {
                $mercadopagoId = $request->input('id');

                if (!$mercadopagoId) {
                    Log::warning('ID de Mercado Pago no recibido en el webhook.');
                    return;
                }

                Log::info("Webhook de payment recibido.", ['mercadopago_id' => $mercadopagoId]);

                try {
                    $payment = $this->paymentClient->get($mercadopagoId);
                    $orderId = $payment->external_reference;
                    Log::info("External reference encontrado en payment.", ['order_id' => $orderId]);
                } catch (Exception $e) {
                    Log::error("Error al obtener payment de la API de Mercado Pago. Verifique el access token y los permisos.", [
                        'exception' => $e->getMessage(),
                        'mercadopago_id' => $mercadopagoId,
                        'trace' => $e->getTraceAsString()
                    ]);
                    throw $e;
                }

                $order = Order::find($orderId);

                if (!$order) {
                    Log::warning('Orden no encontrada en la base de datos.', ['order_id_buscado' => $orderId]);
                    return;
                }

                if ($order->payment_status === 'approved') {
                    Log::info("Orden ya procesada y aprobada. No se requiere acción.", ['order_id' => $order->id]);
                    return;
                }

                if ($payment->status === 'approved') {
                    $order->payment_status = 'approved';
                    $order->mp_payment_id = $mercadopagoId;
                    $order->save();
                    $this->generateAndEmailTickets($order);
                }
            });

            Log::info("Webhook procesado exitosamente.", ['order_id' => $orderId]);
            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            Log::error('Error al procesar el webhook de Mercado Pago.', [
                'exception' => $e->getMessage(),
                'order_id' => $orderId ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['status' => 'error'], 500);
        }
    }

    private function generateAndEmailTickets(Order $order)
    {
        Log::info("Generando tickets para la orden #{$order->id}.");
        $evento = $order->event;

        if (!$evento) {
            Log::error("No se encontró el evento para la orden #{$order->id}.");
            return;
        }

        $ticketsCount = $order->tickets_count ?? 1;
        $ticketsDataForEmail = [];

        for ($i = 0; $i < $ticketsCount; $i++) {
            $unique_code = Str::upper(Str::random(10));
            $qrData = route('tickets.validate', ['code' => $unique_code]);
            $qrFileName = 'qr-' . Str::uuid() . '.png';
            $qrPath = 'qrcodes/' . $qrFileName;

            try {
                // ✅ CAMBIO CLAVE: Cambiamos el tamaño del código QR a 350x350 píxeles.
                $qrImage = QrCode::format('png')
                    ->backgroundColor(255, 255, 255)
                    ->size(550) // <-- Nuevo tamaño
                    ->margin(10)
                    ->generate($qrData);

                Storage::disk('public')->put($qrPath, $qrImage);
                Log::info("QR Code generado y guardado en: " . Storage::disk('public')->path($qrPath));

                $ticket = PurchasedTicket::create([
                    'order_id' => $order->id,
                    'entrada_id' => $order->event_id,
                    'unique_code' => $unique_code,
                    'qr_path' => $qrPath,
                ]);

                $ticketsDataForEmail[] = [
                    'id' => $ticket->id,
                    'unique_code' => $unique_code,
                    'nombre_evento' => $evento->nombre,
                    'qr_path' => $qrPath,
                    'qr_url' => Storage::disk('public')->url($qrPath),
                ];
            } catch (Exception $e) {
                Log::error("Error al generar o guardar el QR.", ['exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
                continue;
            }
        }

        try {
            Log::info("Tickets generados. Ahora enviando correo a: {$order->buyer_email}");
            Mail::to($order->buyer_email)->send(new TicketsPurchasedMail($ticketsDataForEmail, $order));
            Log::info("Correo de tickets enviado para la orden #{$order->id}.");
        } catch (Exception $e) {
            Log::error('Error al generar o enviar tickets.', [
                'exception' => $e->getMessage(),
                'order_id' => $order->id,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function success(Request $request)
    {
        $paymentId = $request->query('payment_id');

        if ($paymentId) {
            try {
                $order = Order::where('mp_payment_id', $paymentId)->first();

                if ($order && $order->payment_status === 'approved') {
                    return view('mercadopago.success', ['order' => $order]);
                }
            } catch (\Exception $e) {
                Log::error('Error al procesar la página de éxito de Mercado Pago.', ['exception' => $e]);
            }
        }

        return view('mercadopago.failure');
    }
}
