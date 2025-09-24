<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Order;
use App\Models\PurchasedTicket;
use Illuminate\Http\Request;
use MercadoPago\MercadoPagoConfig;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketsPurchasedMail;
use Illuminate\Support\Facades\DB;
use MercadoPago\Client\MerchantOrder\MerchantOrderClient;
use MercadoPago\Client\Payment\PaymentClient;
use Exception;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MercadoPagoController extends Controller
{
    /**
     * @var \MercadoPago\Client\Payment\PaymentClient
     */
    private $client;

    /**
     * @var \MercadoPago\Client\Payment\PaymentClient
     */
    private $paymentClient;

    /**
     * @var \MercadoPago\Client\MerchantOrder\MerchantOrderClient
     */
    private $merchantOrderClient;

    public function __construct()
    {
        MercadoPagoConfig::setAccessToken(config('services.mercadopago.platform_access_token'));
        $this->client = new PaymentClient();
        $this->paymentClient = new PaymentClient();
        $this->merchantOrderClient = new MerchantOrderClient();
    }

    /**
     * Procesa los webhooks de Mercado Pago.
     * @param Request $request
     */
    public function handleWebhook(Request $request)
    {
        Log::info('Webhook de Mercado Pago recibido.', $request->all());

        $topic = $request->input('topic');
        $order = null;
        $orderId = null;

        try {
            DB::transaction(function () use ($request, $topic, &$order, &$orderId) {
                $mercadopagoId = $request->input('id');

                if (!$mercadopagoId) {
                    Log::warning('ID de Mercado Pago no recibido en el webhook.');
                    return;
                }

                if ($topic === 'merchant_order') {
                    Log::info("Webhook de merchant_order recibido.", ['mercadopago_id' => $mercadopagoId]);
                    try {
                        $merchantOrder = $this->merchantOrderClient->get($mercadopagoId);
                        $orderId = $merchantOrder->external_reference;
                        Log::info("External reference encontrado en merchant_order.", ['order_id' => $orderId]);
                        $order = Order::find($orderId);
                    } catch (Exception $e) {
                        Log::error("Error al obtener merchant_order de la API de Mercado Pago. Verifique el access token y los permisos.", [
                            'exception' => $e->getMessage(),
                            'mercadopago_id' => $mercadopagoId,
                            'trace' => $e->getTraceAsString()
                        ]);
                        // Devolver para salir de la transacción y no procesar más
                        return;
                    }
                } elseif ($topic === 'payment') {
                    Log::info("Webhook de payment recibido.", ['mercadopago_id' => $mercadopagoId]);
                    try {
                        $payment = $this->paymentClient->get($mercadopagoId);
                        $orderId = $payment->external_reference;
                        Log::info("External reference encontrado en payment.", ['order_id' => $orderId]);
                        $order = Order::find($orderId);
                    } catch (Exception $e) {
                        Log::error("Error al obtener payment de la API de Mercado Pago. Verifique el access token y los permisos.", [
                            'exception' => $e->getMessage(),
                            'mercadopago_id' => $mercadopagoId,
                            'trace' => $e->getTraceAsString()
                        ]);
                        // Devolver para salir de la transacción y no procesar más
                        return;
                    }
                }

                if (!$order) {
                    Log::warning('Orden no encontrada en la base de datos.', ['id_recibido' => $mercadopagoId, 'order_id_buscado' => $orderId, 'topic' => $topic]);
                    return;
                }

                // Si la orden ya está aprobada, no hacemos nada para evitar duplicados.
                if ($order->payment_status === 'approved') {
                    Log::info("Orden ya procesada y aprobada. No se requiere acción.", ['order_id' => $order->id]);
                    return;
                }

                // Procesar la orden
                if ($topic === 'payment' && isset($payment) && $payment->status === 'approved') {
                    $order->payment_status = 'approved';
                    $order->mp_payment_id = $mercadopagoId;
                    $order->save();
                    $this->generateAndEmailTickets($order);
                } elseif ($topic === 'merchant_order' && isset($merchantOrder) && $merchantOrder->status === 'closed') {
                    // La orden de comerciante está cerrada, lo que implica que el pago ha sido aprobado.
                    // Verificamos si ya tenemos el payment_id para no volver a procesar.
                    if (!$order->mp_payment_id && !empty($merchantOrder->payments) && isset($merchantOrder->payments[0]->id)) {
                        $order->mp_payment_id = $merchantOrder->payments[0]->id;
                        $order->payment_status = 'approved';
                        $order->save();
                        $this->generateAndEmailTickets($order);
                    }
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
     * @param Order $order
     * @return void
     */
    private function generateAndEmailTickets(Order $order)
    {
        Log::info("Generando tickets para la orden #{$order->id}.");

        // --- CAMBIO IMPORTANTE: Ahora usamos la relación `event()` de la orden para obtener el evento directamente ---
        // Esto soluciona el error `Undefined method eventos()`
        $evento = $order->event;

        if (!$evento) {
            Log::error("No se encontró el evento para la orden #{$order->id}.");
            return;
        }

        $ticketsCount = $order->tickets_count ?? 1;
        $ticketsDataForEmail = [];

        for ($i = 0; $i < $ticketsCount; $i++) {
            $unique_code = substr(strtoupper(md5(uniqid(mt_rand(), true))), 0, 10);

            $ticket = PurchasedTicket::create([
                'order_id' => $order->id,
                'entrada_id' => $order->event_id, // Usamos el event_id de la orden
                'unique_code' => $unique_code,
            ]);

            $qrData = route('tickets.validate', ['code' => $unique_code]);
            $qrSvg = QrCode::size(200)->generate($qrData);

            $ticketsDataForEmail[] = [
                'id' => $ticket->id,
                'unique_code' => $unique_code,
                'nombre_evento' => $evento->nombre,
                'qr_svg' => $qrSvg,
                'download_url' => route('tickets.download', ['code' => $unique_code])
            ];
        }

        Log::info("Tickets generados. Ahora enviando correo a: {$order->buyer_email}");
        Mail::to($order->buyer_email)->send(new TicketsPurchasedMail($ticketsDataForEmail, $order));
        Log::info("Correo de tickets enviado para la orden #{$order->id}.");
    }

    /**
     * Muestra la página de éxito después de un pago aprobado.
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function success(Request $request)
    {
        // Obtiene el ID de pago de los parámetros de la URL
        $paymentId = $request->query('payment_id');

        if ($paymentId) {
            try {
                // Busca la orden que coincida con el ID de pago
                $order = Order::where('mp_payment_id', $paymentId)->first();

                if ($order && $order->payment_status === 'approved') {
                    // Si la orden existe y está aprobada, muestra la vista de éxito.
                    return view('mercadopago.success', ['order' => $order]);
                }
            } catch (\Exception $e) {
                Log::error('Error al procesar la página de éxito de Mercado Pago.', ['exception' => $e]);
            }
        }

        // Si el pago no fue exitoso o la orden no se encuentra, muestra un mensaje de error o redirige.
        return view('mercadopago.failure');
    }
}
