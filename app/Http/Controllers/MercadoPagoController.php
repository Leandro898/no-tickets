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

/**
 * Controlador para manejar la lógica de pagos con Mercado Pago.
 * Incluye el procesamiento de webhooks y la gestión de la página de éxito.
 */
class MercadoPagoController extends Controller
{
    /**
     * @var \MercadoPago\Client\Payment\PaymentClient
     */
    private $paymentClient;

    public function __construct()
    {
        // Configura el SDK de Mercado Pago con el Access Token de la plataforma.
        MercadoPagoConfig::setAccessToken(config('services.mercadopago.platform_access_token'));
        $this->paymentClient = new PaymentClient();
    }

    /**
     * Maneja las notificaciones de webhook enviadas por Mercado Pago.
     * Este es el método principal para actualizar el estado del pedido.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handleWebhook(Request $request)
    {
        Log::info('Webhook de Mercado Pago recibido.', $request->all());

        $topic = $request->input('topic');
        $orderId = null;

        // Validamos que el topic sea 'payment'. Otros topics como 'merchant_order' se omiten.
        if ($topic !== 'payment') {
            Log::info("Webhook de topic '{$topic}' recibido y omitido.", ['id' => $request->input('id')]);
            return response()->json(['status' => 'ok']);
        }

        try {
            // Usamos una transacción de base de datos para asegurar que las operaciones
            // se ejecuten de manera atómica. Si algo falla, todo se revierte.
            DB::transaction(function () use ($request, &$orderId) {
                $mercadopagoId = $request->input('id');

                if (!$mercadopagoId) {
                    Log::warning('ID de Mercado Pago no recibido en el webhook.');
                    return;
                }

                Log::info("Webhook de payment recibido.", ['mercadopago_id' => $mercadopagoId]);

                try {
                    // Obtenemos los detalles del pago de la API de Mercado Pago.
                    $payment = $this->paymentClient->get($mercadopagoId);
                    $orderId = $payment->external_reference;
                    Log::info("External reference encontrado en payment. (desde webhook) ", ['order_id' => $orderId]);
                } catch (Exception $e) {
                    Log::error("Error al obtener payment de la API de Mercado Pago. Verifique el access token y los permisos.", [
                        'exception' => $e->getMessage(),
                        'mercadopago_id' => $mercadopagoId,
                        'trace' => $e->getTraceAsString()
                    ]);
                    // Relanzamos la excepción para que la transacción se revierta.
                    throw $e;
                }

                $order = Order::find($orderId);

                if (!$order) {
                    Log::warning('Orden no encontrada en la base de datos.', ['order_id_buscado' => $orderId]);
                    return;
                }

                // Verificamos si la orden ya fue procesada para evitar duplicidad.
                if ($order->payment_status === 'approved') {
                    Log::info("Orden ya procesada y aprobada. No se requiere acción.", ['order_id' => $order->id]);
                    return;
                }

                // Si el estado del pago es 'approved', actualizamos la orden en nuestra DB.
                if ($payment->status === 'approved') {
                    $order->payment_status = 'approved';
                    $order->mp_payment_id = $mercadopagoId;
                    $order->save();
                    // Enviamos los emails con los tickets.
                    $this->sendEmails($order);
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

    /**
     * Genera los tickets, los guarda en la base de datos y envía los correos.
     *
     * @param Order $order
     * @return void
     */
    private function sendEmails(Order $order)
    {
        $evento = $order->event;
        if (!$evento) {
            Log::error("No se encontró el evento para la orden #{$order->id}.");
            return;
        }

        $itemsData = json_decode($order->items_data, true);

        if (empty($itemsData)) {
            Log::error("No se encontraron datos de items en la orden #{$order->id}.");
            return;
        }
        $entradaId = $itemsData[0]['entrada_id'] ?? null;
        if (!$entradaId) {
            Log::error("No se encontró el ID de la entrada en la orden #{$order->id}.");
            return;
        }

        $ticketsCount = 0;
        foreach ($itemsData as $item) {
            // ✅ Cambio corregido: ahora usa 'cantidad' en lugar de 'quantity'
            $ticketsCount += $item['cantidad'] ?? 0;
        }

        if ($ticketsCount === 0) {
            Log::warning("El conteo de tickets es 0 para la orden #{$order->id}. No se enviarán tickets.");
            return;
        }

        $ticketsDataForEmail = [];

        for ($i = 0; $i < $ticketsCount; $i++) {
            $unique_code = Str::upper(Str::random(5));
            // La ruta para validar el ticket, que será la URL del QR.
            $qrData = route('tickets.validate', ['code' => $unique_code]);
            $qrFileName = 'qr-' . Str::uuid() . '.png';
            $qrPath = 'qrcodes/' . $qrFileName;

            try {
                // Generamos y guardamos el código QR.
                $qrImage = QrCode::format('png')
                    ->backgroundColor(255, 255, 255)
                    ->size(550)
                    ->margin(10)
                    ->generate($qrData);

                Storage::disk('public')->put($qrPath, $qrImage);

                // Creamos el registro del ticket en la base de datos.
                $ticket = PurchasedTicket::create([
                    'order_id' => $order->id,
                    'entrada_id' => $entradaId,
                    'unique_code' => $unique_code,
                    'qr_path' => $qrPath,
                    'buyer_full_name' => $order->buyer_full_name,
                    'buyer_email' => $order->buyer_email,
                ]);

                $ticketsDataForEmail[] = [
                    'id' => $ticket->id,
                    'unique_code' => $unique_code,
                    'nombre_evento' => $evento->nombre,
                    'qr_path' => $qrPath,
                    // URL pública para mostrar el QR en el correo electrónico.
                    'qr_url' => Storage::disk('public')->url($qrPath),
                ];
            } catch (Exception $e) {
                Log::error("Error al generar o guardar el QR.", ['exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
                continue;
            }
        }

        // Verificamos si el cliente es nuevo o recurrente para un posible email de bienvenida.
        $existingOrders = Order::where('buyer_email', $order->buyer_email)
            ->where('payment_status', 'approved')
            ->count();

        // Si es la primera compra, se podría enviar un email de bienvenida.
        if ($existingOrders === 1) {
            Log::info("Primera compra detectada. Enviando email de bienvenida a: {$order->buyer_email}");
            // TODO: Descomenta y reemplaza 'WelcomeMail' con el nombre de tu clase de correo de bienvenida.
            // Mail::to($order->buyer_email)->send(new WelcomeMail()); 
        }

        // Siempre envía el correo de confirmación de la compra con los tickets.
        Log::info("Tickets generados. Ahora enviando correo a: {$order->buyer_email}");
        Mail::to($order->buyer_email)->send(new TicketsPurchasedMail($ticketsDataForEmail, $order));
        Log::info("Correo de tickets enviado para la orden #{$order->id}.");
    }

    /**
     * Muestra la página de éxito después de que el usuario regresa de Mercado Pago.
     * Esta es una medida de contingencia en caso de que el webhook falle.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function success(Request $request)
    {
        $paymentId = $request->query('payment_id');

        if ($paymentId) {
            try {
                // Buscamos la orden por el ID de pago de Mercado Pago.
                $order = Order::where('mp_payment_id', $paymentId)->first();

                if ($order) {
                    // Esta lógica es crucial para manejar el caso de una carrera de datos (race condition)
                    // donde el usuario es redirigido a esta página antes de que el webhook sea procesado.
                    if ($order->payment_status !== 'approved') {
                        $order->payment_status = 'approved';
                        $order->save();
                        // Generamos los tickets y enviamos los emails como fallback.
                        $this->sendEmails($order);
                    }

                    return view('mercadopago.success', ['order' => $order]);
                }
            } catch (\Exception $e) {
                Log::error('Error al procesar la página de éxito de Mercado Pago.', ['exception' => $e]);
            }
        }

        // Si no se encuentra el pago o hay un error, se redirige a la página de fallo.
        return view('mercadopago.failure');
    }

    /**
     * Muestra la página de fallo después de un intento de pago fallido.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failure(Request $request)
    {
        $orderId = $request->query('external_reference');
        $order = Order::find($orderId);

        // Opcional: Actualizar el estado de la orden a 'failed' si es necesario
        if ($order && $order->payment_status !== 'approved') {
            $order->payment_status = 'failed';
            $order->save();
        }

        return view('mercadopago.failure', ['order' => $order]);
    }

    /**
     * Muestra la página de estado pendiente.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function pending(Request $request)
    {
        $orderId = $request->query('external_reference');
        $order = Order::find($orderId);

        // Opcional: Actualizar el estado de la orden a 'pending'
        if ($order && $order->payment_status !== 'approved') {
            $order->payment_status = 'pending';
            $order->save();
        }

        return view('mercadopago.pending', ['order' => $order]);
    }
}
