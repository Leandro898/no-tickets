<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\PurchasedTicket; // ✅ IMPORTACIÓN AGREGADA
use App\Models\Evento; // ✅ IMPORTACIÓN AGREGADA
use App\Models\User; // ✅ IMPORTACIÓN AGREGADA


class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'event_id',
        'buyer_full_name',
        'buyer_email',
        'buyer_phone',
        'buyer_dni',
        'total_amount',
        'items_data',
        'payment_status',
        'mp_payment_id',
        'mp_preference_id',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
    ];

    /**
     * Una Orden de Compra tiene muchas Entradas Compradas (PurchasedTicket).
     */
    public function purchasedTickets(): HasMany
    {
        return $this->hasMany(PurchasedTicket::class);
    }

    /**
     * Una Orden de Compra pertenece a un Evento.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Evento::class, 'event_id');
    }

    /**
     * Relacion de Order con User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
