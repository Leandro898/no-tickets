<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Evento;
use App\Models\Entrada;
use App\Models\PurchasedTicket;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use App\Mail\InvitacionEnviada;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class PublicInvitationForm extends Component
{
    public Evento $evento;
    public $password;
    public $passwordCorrect = false;

    public $invitados = [
        ['nombre' => '', 'email' => '', 'telefono' => '', 'dni' => '']
    ];

    public function mount($slug)
    {
        Log::info('Mount: El componente está siendo montado para el slug: ' . $slug);
        $this->evento = Evento::where('slug', $slug)->firstOrFail();
        Log::info('Mount: Evento encontrado: ' . $this->evento->nombre);

        if (empty($this->evento->password_invitacion)) {
            $this->passwordCorrect = true;
        }
    }

    public function addInvitado()
    {
        $this->invitados[] = ['nombre' => '', 'email' => '', 'telefono' => '', 'dni' => ''];
    }

    public function removeInvitado($index)
    {
        unset($this->invitados[$index]);
        $this->invitados = array_values($this->invitados);
    }

    public function submitPassword()
    {
        Log::info('submitPassword: Método llamado.');

        $this->validate([
            'password' => 'required',
        ]);

        if (Hash::check($this->password, $this->evento->password_invitacion)) {
            $this->passwordCorrect = true;
            Log::info('submitPassword: La contraseña es CORRECTA. El estado passwordCorrect se ha cambiado a true.');
            session()->flash('message', 'Contraseña correcta. Ahora puedes completar tus datos.');
        } else {
            Log::warning('submitPassword: La contraseña es INCORRECTA.');
            throw ValidationException::withMessages([
                'password' => 'La contraseña de invitación es incorrecta.',
            ]);
        }
    }

    public function register()
    {
        Log::info('register: Método de registro llamado.');

        $this->validate([
            'invitados.*.nombre' => 'required|string|max:255',
            'invitados.*.email' => 'required|email|max:255',
            'invitados.*.telefono' => 'nullable|string|max:20',
            'invitados.*.dni' => 'nullable|string|max:20',
        ]);
        Log::info('register: Validación de formulario exitosa. Datos validados.');

        DB::beginTransaction();

        try {
            // Busca la entrada y la bloquea, asegurando la consistencia de los datos
            $invitacionEntrada = Entrada::where('evento_id', $this->evento->id)
                ->where('tipo', 'invitacion')
                ->lockForUpdate()
                ->first();

            // Si la entrada no existe, la crea con los valores iniciales
            if (!$invitacionEntrada) {
                $invitacionEntrada = Entrada::create([
                    'evento_id' => $this->evento->id,
                    'tipo' => 'invitacion',
                    'nombre' => 'Entrada por Invitación',
                    'descripcion' => 'Entrada gratuita para el evento.',
                    'precio' => 0,
                    'stock_inicial' => $this->evento->cupo_invitaciones,
                    'stock_actual' => $this->evento->cupo_invitaciones,
                    'cantidad_disponible' => $this->evento->cupo_invitaciones,
                    'cantidad_vendida' => 0,
                ]);
            }
            Log::info('register: Entrada de invitación encontrada o creada. ID: ' . $invitacionEntrada->id);
            Log::info('register: Fila bloqueada para su procesamiento. Se está verificando la disponibilidad.');

            // ✅ LÓGICA DE PROTECCIÓN: Si el valor de la base de datos es nulo o vacío, lo corregimos
            if (is_null($invitacionEntrada->cantidad_disponible)) {
                $invitacionEntrada->cantidad_disponible = $this->evento->cupo_invitaciones;
                $invitacionEntrada->save();
                $invitacionEntrada->refresh(); // Refrescamos el objeto en memoria
                Log::info('register: Se ha detectado un valor nulo. El campo cantidad_disponible ha sido corregido a: ' . $invitacionEntrada->cantidad_disponible);
            }

            // Muestra el valor exacto del cupo disponible antes de la comprobación
            Log::info('register: Valor de cantidad_disponible ANTES de la comprobación: ' . $invitacionEntrada->cantidad_disponible);

            // Verificación final del cupo disponible
            if ($invitacionEntrada->cantidad_disponible < count($this->invitados)) {
                DB::rollBack();
                session()->flash('error', 'Lo sentimos, no hay cupo de invitaciones disponible para el número de invitados que ha introducido.');
                return;
            }

            foreach ($this->invitados as $invitado) {
                // Validación para evitar emails duplicados en la misma entrada
                $existing = PurchasedTicket::where('email', $invitado['email'])
                    ->where('entrada_id', $invitacionEntrada->id)
                    ->first();

                if ($existing) {
                    DB::rollBack();
                    session()->flash('error', 'El email ' . $invitado['email'] . ' ya tiene una invitación para este evento. Por favor, revisa tus datos o usa un correo diferente.');
                    Log::warning('register: Intento de registro con email duplicado. Rollback de la transacción.');
                    return;
                }

                // Crea el ticket y actualiza el stock
                $invitacion = PurchasedTicket::create([
                    'order_id'      => null,
                    'entrada_id'    => $invitacionEntrada->id,
                    'unique_code'   => Str::uuid(),
                    'qr_path'       => null,
                    'status'        => 'registrado',
                    'buyer_name'    => $invitado['nombre'],
                    'email'         => $invitado['email'],
                    'telefono'      => $invitado['telefono'],
                    'dni'           => $invitado['dni'],
                    'ticket_type'   => 'invitacion',
                    'short_code'    => Str::random(5),
                ]);

                $invitacionEntrada->decrement('cantidad_disponible');
                $invitacionEntrada->increment('cantidad_vendida');

                Log::info('register: PurchasedTicket creado exitosamente con ID: ' . $invitacion->id);

                // Genera y guarda el código QR
                Log::info('register: Generando código QR.');
                $qrCodePath = 'qrcodes/invitacion-' . $invitacion->unique_code . '.svg';
                Storage::disk('public')->put(
                    $qrCodePath,
                    // ✅ CORRECCIÓN AQUÍ: Usamos 'tickets.validate' en lugar de 'ticket.validate'
                    QrCode::size(250)->generate(route('tickets.validate', ['code' => $invitacion->unique_code]))
                );
                Log::info('register: QR guardado en la ruta: ' . $qrCodePath);

                $invitacion->qr_path = $qrCodePath;
                $invitacion->save();

                // Pone el correo en la cola de envíos
                Log::info('register: Intentando poner el correo en la cola de envíos para: ' . $invitacion->email);
                Mail::to($invitado['email'])->send(new InvitacionEnviada($invitacion));
                Log::info('register: El método Mail::to()->send() se ejecutó sin errores.');
            }

            $invitacionEntrada->save();
            DB::commit();
            Log::info('register: Lógica de QR y email completada. Transacción confirmada y candado liberado.');

            return redirect()->route('invitacion.confirmacion', ['invitacion_id' => $invitacion->id]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar la invitación: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            session()->flash('error', 'Ocurrió un error inesperado al procesar tu solicitud. Por favor, inténtalo de nuevo.');
            return;
        }
    }

    public function render()
    {
        Log::info('Render: El método render está siendo llamado. Estado de passwordCorrect: ' . ($this->passwordCorrect ? 'true' : 'false'));
        return view('livewire.public-invitation-form', ['evento' => $this->evento]);
    }
}
