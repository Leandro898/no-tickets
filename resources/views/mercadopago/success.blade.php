@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-10 flex items-center justify-center">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-lg text-center border border-gray-200">

        {{-- ICONO DE ÉXITO --}}
        <div class="flex justify-center mb-6">
            <div class="bg-green-100 p-4 rounded-full">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2l4-4m5 2a9 9 0 11-18 0a9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        {{-- TITULO --}}
        <h1 class="text-2xl font-bold text-green-600 mb-2">¡Compra exitosa! 🎉</h1>
        <p class="text-gray-600 mb-6">
            Tu pago fue aprobado. Recibirás los tickets en tu correo electrónico en los próximos minutos.
        </p>

        {{-- DETALLES DEL PEDIDO --}}
        @if(isset($order))
        <div class="bg-gray-50 rounded-lg p-5 text-left text-sm mb-6 border border-gray-200">
            <p class="mb-2"><span class="font-semibold text-gray-800">🆔 ID de la Orden:</span> {{ $order->id }}</p>
            <p class="mb-2"><span class="font-semibold text-gray-800">🎟️ Tickets Comprados:</span> {{ $order->tickets_count }}</p>
            <p class="mb-2"><span class="font-semibold text-gray-800">💵 Total Pagado:</span> ${{ number_format($order->total, 2) }}</p>
            <p class="mb-2"><span class="font-semibold text-gray-800">📧 Correo del Comprador:</span> {{ $order->buyer_email }}</p>
            <p class="mt-3 text-gray-500 text-xs">
                ⚠️ Si no recibes los tickets, revisa tu carpeta de spam.
            </p>
        </div>
        @else
        <p class="text-red-500 mt-4">No se pudo encontrar la información del pedido. Revisa tu correo electrónico para confirmar el pago.</p>
        @endif

        {{-- BOTON VOLVER --}}
        <a href="{{ route('home') }}"
            class="inline-block px-6 py-3 mt-4 bg-blue-600 text-white font-semibold rounded-lg shadow hover:bg-blue-700 transition">
            ⬅️ Regresar al inicio
        </a>
    </div>
</div>
@endsection