@extends('layouts.app')

@push('styles')
<style>
    /* Color de marca */
    .text-purple-brand {
        color: #56238A;
    }

    /* Caja del QR con margen blanco y borde */
    .qr-wrapper {
        background: #fff;
        padding: 20px;
        border-radius: 16px;
        border: 4px solid #56238A;
        display: inline-block;
    }
</style>
@endpush

@section('content')
<div class="min-h-screen flex flex-col items-center justify-center p-6">

    <!-- Tarjeta principal -->
    <div class="bg-white rounded-3xl shadow-2xl max-w-xl w-full text-center overflow-hidden">

        <!-- Header -->
        <header class="bg-purple-700 text-white py-6 px-4">
            <h1 class="text-4xl md:text-5xl font-extrabold">🎟️ Tu E-Ticket</h1>
            <p class="mt-2 text-lg md:text-xl opacity-90">Mostrá este código en el acceso</p>
        </header>

        <!-- Contenido principal -->
        <div class="p-8 space-y-8">

            <!-- Evento -->
            <div>
                <h2 class="text-2xl font-bold text-purple-brand mb-2">{{ $ticket->entrada->evento->name }}</h2>
                <p class="text-gray-600">
                    {{ \Carbon\Carbon::parse($ticket->entrada->evento->start_date)->translatedFormat('l d F Y · H:i') }}
                </p>
                <p class="text-gray-500">{{ $ticket->entrada->evento->location }}</p>
            </div>

            <!-- QR destacado -->
            <div class="flex justify-center">
                <div class="qr-wrapper shadow-md">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data={{ $ticket->short_code }}"
                        alt="Código QR del ticket"
                        class="w-64 h-64">
                </div>
            </div>
            <p class="text-sm text-gray-500">Escaneá el código para validar tu acceso</p>

            <!-- Datos del ticket -->
            <div class="space-y-2">
                <p class="text-5xl font-extrabold tracking-wider text-purple-brand">{{ $ticket->short_code }}</p>
                <p class="text-gray-700 font-semibold text-lg">{{ $ticket->entrada->name }}</p>
                <p class="text-gray-600">
                    A nombre de: <span class="font-bold">{{ $ticket->order->buyer_full_name }}</span>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection