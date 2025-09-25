<?php

namespace App\Http\Controllers;

use App\Mail\PurchaseWelcomeMail;
use App\Models\Evento;
use App\Models\Order;
use App\Models\Entrada;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\MercadoPagoConfig;
use Exception;
use MercadoPago\Exceptions\MPApiException;
use App\Http\Controllers\MercadoPagoController;

class CompraEntradaSplitController extends Controller
{
    /**
     * Paso 1: muestro la vista donde el usuario elige cantidad.
     */
    public function show(Evento $evento)
    {
        $evento->load('entradas');
        return view('comprar-entrada-split', compact('evento'));
    }

    /**
     * Paso 1 (POST): recibo entrada_id + cantidad, los valido y guardo en sesión.
     */
    public function store(Request $request, Evento $evento)
    {
        Log::info('Request data received:', $request->all()); // Log all request data before validation

        $data = $request->validate([
            'entrada_id' => 'required|integer|exists:entradas,id',
            'cantidad' => 'required|integer|min:1',
        ]);

        // ✅ Ponga el log aquí para ver los datos del formulario
        Log::info('Datos del formulario recibidos:', $data);

        // Compruebo que la entrada pertenezca al evento y tenga stock
        $entrada = $evento->entradas()->findOrFail($data['entrada_id']);
        if ($data['cantidad'] > $entrada->stock_actual) {
            return back()
                ->withErrors(['cantidad' => 'No hay stock suficiente.'])
                ->withInput();
        }

        // Guardo en sesión para el siguiente paso
        session([
            'compra.entrada_id' => $entrada->id,
            'compra.cantidad' => $data['cantidad'],
        ]);

        // Redirijo al formulario de datos del comprador
        return redirect()->route('eventos.comprar.split.showDatos', $evento);
    }

    /**
     * Paso 2: muestro el formulario de datos del comprador,
     * precargando la entrada y cantidad seleccionadas.
     */
    public function showDatos(Evento $evento)
    {
        $evento->load('entradas');

        $entradaId = session('compra.entrada_id');
        $cantidad = session('compra.cantidad', 1);

        if (!$entradaId) {
            return redirect()
                ->route('eventos.comprar.split', $evento)
                ->withErrors('Debes seleccionar una entrada primero.');
        }

        $entrada = $evento->entradas->firstWhere('id', $entradaId);
        $subtotal = $entrada->precio * $cantidad;

        return view('comprar-entrada-datos', compact('evento', 'entrada', 'cantidad', 'subtotal'));
    }

    /**
     * Paso 2 (POST): recibo los datos personales, creo la orden
     * y genero la preferencia de Mercado Pago.
     */
    public function storeDatos(Request $request)
    {
        $datosCompra = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
        ]);
        $request->session()->put('datosCompra', $datosCompra);

        $compra = $request->session()->get('compra');

        if (!$compra || !$datosCompra) {
            return redirect()->route('home')->withErrors(['error' => 'No se encontraron datos de compra en la sesión.']);
        }

        // Creación de la orden antes de la transacción para obtener un ID.
        $entrada = Entrada::find($compra['entrada_id']);
        if (!$entrada || !$entrada->evento || !$entrada->evento->organizador) {
            // Manejamos el error si no se encuentra la entrada antes de continuar
            return redirect()->back()->withErrors(['error' => 'No se pudo procesar la compra.']);
        }

        $subtotal = $entrada->precio * $compra['cantidad'];
        $commission = $subtotal * config('mercadopago.platform_fee_percentage');

        $order = Order::create([
            'buyer_full_name' => $datosCompra['nombre'],
            'buyer_email' => $datosCompra['email'],
            'subtotal' => $subtotal,
            'commission' => $commission,
            'total_amount' => $subtotal,
            'event_id' => $entrada->evento_id,
            'seller_user_id' => $entrada->evento->organizador->id,
            'payment_status' => 'pending',
            'tickets_count' => $compra['cantidad'],
            'items_data' => json_encode([
                [
                    'entrada_id' => $entrada->id,
                    'cantidad' => $compra['cantidad'],
                    'nombre' => $entrada->nombre,
                    'precio' => $entrada->precio,
                ],
            ]),
        ]);

        // =========================================================================
        // ✅ LÓGICA CLAVE: Vamos a ser más explícitos y manejar la búsqueda y
        // la creación del usuario por separado, para mayor robustez.
        // =========================================================================
        $user = User::where('email', $datosCompra['email'])->first();
        $wasCreated = false;

        if (!$user) {
            try {
                $user = User::create([
                    'email' => $datosCompra['email'],
                    'name' => $datosCompra['nombre'],
                    'password' => bcrypt(uniqid())
                ]);
                $wasCreated = true;
                Log::info('Usuario creado exitosamente.');
            } catch (\Exception $e) {
                Log::error('Excepción al intentar crear el usuario: ' . $e->getMessage());
                return redirect()->back()->withErrors(['error' => 'No se pudo crear o encontrar tu cuenta. Por favor, inténtalo de nuevo.']);
            }
        }

        // Si el usuario no se pudo encontrar o crear después de todo, lo manejamos.
        if (!$user) {
            Log::error('El usuario no pudo ser encontrado o creado.');
            return redirect()->back()->withErrors(['error' => 'No se pudo crear o encontrar tu cuenta. Por favor, inténtalo de nuevo.']);
        }

        // El email solo se envía si el usuario fue creado por primera vez.
        if ($wasCreated) {
            try {
                $token = Password::broker()->createToken($user);
                $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
                Mail::to($user->email)->send(new PurchaseWelcomeMail($order, $resetUrl));
                Log::info('Email de bienvenida enviado.');
            } catch (Exception $e) {
                Log::error('Error al enviar el correo de bienvenida: ' . $e->getMessage());
            }
        }
        // =========================================================================

        // Usamos una transacción para garantizar la integridad de los datos
        DB::beginTransaction();

        try {
            $entrada = Entrada::lockForUpdate()->find($compra['entrada_id']);

            if (!$entrada) {
                throw new Exception('La entrada seleccionada no es válida.');
            }

            if ($compra['cantidad'] > $entrada->stock_actual) {
                throw new Exception('No hay stock suficiente disponible en este momento. Por favor, intente con una cantidad menor.');
            }

            $vendorAccessToken = $entrada->evento->organizador->getMercadoPagoAccessToken();

            Log::info('Vendor Access Token recuperado: ' . $vendorAccessToken);

            if (empty($vendorAccessToken)) {
                throw new Exception('El productor no ha configurado un método de pago en Mercado Pago.');
            }

            $items = [
                [
                    'title' => $entrada->nombre,
                    'quantity' => (int)$compra['cantidad'],
                    'unit_price' => (float)$entrada->precio,
                ],
            ];

            $payer = [
                'email' => $datosCompra['email'],
                'name' => $datosCompra['nombre'],
                'identification' => [
                    'type' => 'DNI',
                    'number' => '',
                ],
            ];

            $backUrls = [
                'success' => route('purchase.success', ['order' => $order->id]),
                'failure' => route('purchase.failure', ['order' => $order->id]),
                'pending' => route('purchase.pending', ['order' => $order->id]),
            ];

            MercadoPagoConfig::setAccessToken($vendorAccessToken);
            $client = new PreferenceClient();
            $preference = $client->create([
                'items' => $items,
                'payer' => $payer,
                'back_urls' => $backUrls,
                'external_reference' => $order->id,
                'payment_methods' => [
                    'excluded_payment_types' => [
                        ['id' => 'atm']
                    ],
                    'installments' => 12
                ],
                'auto_return' => 'approved',
                'notification_url' => route('mercadopago.webhook'),
                'statement_descriptor' => 'TICKETSPRO',
                'application_fee' => $commission,
            ]);

            // Ahora guardamos el ID de la preferencia de Mercado Pago en la orden.
            $order->mp_preference_id = $preference->id;
            $order->save();

            // Descontamos el stock actual de la entrada
            $entrada->stock_actual -= $compra['cantidad'];
            $entrada->save();

            DB::commit(); // Confirmar la transacción
            $request->session()->forget(['compra', 'datosCompra']);

            return redirect()->away($preference->init_point);
        } catch (\Exception $e) {
            DB::rollBack(); // Revertir la transacción en caso de error
            Log::error('Error en el proceso de compra: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->withErrors(['error' => 'El productor no ha configurado un método de pago. Por favor, contacta con el organizador del evento para más información.']);
        }
    }

    /**
     * Esta función ya no es necesaria, toda la lógica fue movida a storeDatos.
     */
    private function createPreference(string $vendorAccessToken, array $items, array $payer, int $orderId, array $backUrls, float $commission, float $subtotal)
    {
        // El código de esta función ha sido movido
        // a la función storeDatos para garantizar la
        // sincronización con la base de datos.
    }
}
