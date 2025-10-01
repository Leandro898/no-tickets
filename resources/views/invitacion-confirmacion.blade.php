@extends('layouts.app')

@section('content')
<div class="flex items-center justify-center min-h-[70vh] bg-white">
    <div class="bg-white p-10 rounded-2xl shadow-xl max-w-lg w-full text-center border border-violet-200">

        <!-- Icono de éxito -->
        <div class="flex items-center justify-center w-16 h-16 mx-auto rounded-full bg-violet-100 text-violet-600 mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <!-- Título -->
        <h1 class="text-2xl font-bold text-gray-900 mb-3">¡Registro Exitoso!</h1>

        <!-- Texto -->
        <p class="text-gray-600 mb-2">Tu invitación ha sido registrada correctamente.</p>
        <p class="text-gray-600">Puedes cerrar esta ventana.</p>

        <!-- ID de invitación -->
        @if (isset($invitacion_id))
        <p class="text-violet-600 font-medium mt-6 text-sm">
            ID de Invitación: {{ $invitacion_id }}
        </p>
        @endif

        <!-- Botón para volver -->
        <div class="mt-6">
            <a href="{{ url('/') }}"
                class="inline-block px-6 py-2 rounded-lg bg-violet-600 text-white font-semibold hover:bg-violet-700 transition">
                Volver al inicio
            </a>
        </div>
    </div>
</div>
@endsection