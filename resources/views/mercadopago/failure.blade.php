@extends('layouts.app')

@section('content')
<div class="container mx-auto mt-12 p-4 text-center">
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative max-w-md mx-auto">
        <h1 class="text-2xl font-bold mb-2">Pago Fallido</h1>
        <p class="mb-4">Lo sentimos, ha ocurrido un error y no se ha podido procesar tu pago.</p>
        
        @if(isset($order))
            <div class="bg-red-50 p-4 rounded-md text-left">
                <p><strong>ID de la Orden:</strong> {{ $order->id }}</p>
                <p><strong>Motivo del rechazo:</strong> Por favor, revisa los datos de tu tarjeta o intenta con otro medio de pago.</p>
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
