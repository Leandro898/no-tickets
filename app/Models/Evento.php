<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Jobs\RefundMercadoPagoPayment;

class Evento extends Model
{
    use HasFactory;

    // En App\Models\Evento.php

    protected $fillable = [
        'nombre',
        'slug',
        'ubicacion',
        'fecha_inicio',
        'fecha_fin',
        'descripcion',
        'imagen',
        'estado',
        'organizador_id',
        'restringir_edad',
        'edad_min_hombres',
        'edad_min_mujeres',
        'requerir_dni',
        'has_seats',
        'bg_image_url',
        'map_data',
        'es_privado', // <-- Agregado
        'password_invitacion', // <-- Agregado
        'cupo_invitaciones', // <-- Agregado
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'has_seats' => 'boolean',
    ];

    // Buscar por slug
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // Para que Laravel haga Route Model Binding usando 'slug' en lugar de 'id'
    // public function getRouteKeyName(): string
    // {
    //     if (request()->is('admin/*') || request()->is('filament/*') || request()->is('api/*')) {
    //         return 'id';
    //     }
    //     return 'slug';
    // }

    /**
     * Relación con el modelo Shape.
     * Un evento puede tener múltiples shapes.
     */
    public function shapes()
    {
        return $this->hasMany(Shape::class);
    }


    // Relacion con asientos
    public function seats()
    {
        return $this->hasMany(Seat::class);
    }

    // Relacion con entradas
    public function entradas()
    {
        return $this->hasMany(Entrada::class);
    }

    public function organizador()
    {
        return $this->belongsTo(User::class, 'organizador_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'event_id');
    }

    protected static function booted(): void
    {
        parent::booted();

        // 1) Generar slug único al crear o actualizar
        static::saving(function (Evento $evento) {
            if (empty($evento->slug) || $evento->isDirty('nombre')) {
                $base   = Str::slug($evento->nombre);
                $slug   = $base;
                $i      = 1;
                while (
                    Evento::where('slug', $slug)
                    ->where('id', '<>', $evento->id)
                    ->exists()
                ) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $evento->slug = $slug;
            }
        });

        // 2) Al eliminar un evento, despachar reembolsos de órdenes 'approved'
        static::deleting(function (Evento $evento) {
            Log::info("Iniciando eliminación evento ID {$evento->id}. Despachando reembolsos...");

            $orders = $evento->orders()
                ->where('payment_status', 'approved')
                ->get();

            if ($orders->isEmpty()) {
                Log::info("No hay órdenes 'approved' para el evento ID {$evento->id}.");
            } else {
                foreach ($orders as $order) {
                    RefundMercadoPagoPayment::dispatch($order);
                    Log::info("Reembolso programado para orden ID {$order->id}, MP Payment ID {$order->mp_payment_id}.");
                }
            }
        });
    }

    /**
     * Accesor para obtener la URL de la imagen de fondo.
     * Si no hay imagen, retorna una cadena vacía.
     */
    public function getBgImageUrlAttribute(): ?string
    {
        return ! empty($this->attributes['bg_image_url'])
            ? asset('storage/' . ltrim($this->attributes['bg_image_url'], '/'))
            : null;
    }

}


    
