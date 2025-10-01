@extends('layouts.app')

@section('content')
<div class="container mx-auto mt-12 p-4 text-center">
    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg relative max-w-md mx-auto">
        <h1 class="text-2xl font-bold mb-2">Pago Pendiente</h1>
        <p class="mb-4">Tu pago está siendo procesado y está pendiente de confirmación.</p>
        <p class="mb-4">Recibirás una confirmación por correo electrónico una vez que el pago sea aprobado.</p>
        
        @if(isset($order))
            <div class="bg-yellow-50 p-4 rounded-md text-left">
                <p><strong>ID de la Orden:</strong> {{ $order->id }}</p>
                <p><strong>Detalle:</strong> Los pagos realizados por ventanilla o transferencia pueden tardar en acreditarse.</p>
            </div>
        @endif

        <div class="mt-6">
            <a href="{{ url('/') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                Volver al inicio
            </a>
        </div>
    </div>
</div>
@endsection
