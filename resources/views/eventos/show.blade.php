@extends('layouts.app')

@section('title', $evento->nombre.' – Detalles del Evento')
@section('body-class', 'bg-gray-50 min-h-screen')

@section('content')
<div class="max-w-7xl mx-auto px-6 py-10">

  {{-- Botón volver y Título --}}
  <div class="mb-4 lg:mb-12">
    <div class="flex justify-end mb-8">
      <a href="/" class="bg-white border border-purple-200 text-purple-700 px-4 py-2 rounded-lg shadow hover:bg-purple-50 transition">
        ← Volver a eventos
      </a>
    </div>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-purple-700 text-center pb-16">
      {{ $evento->nombre }}
    </h1>
  </div>

  {{-- Contenedor principal con 2 columnas y separación --}}
  <div class="flex flex-col lg:flex-row lg:space-x-10">

    {{-- Columna izquierda (solo imagen) --}}
    <div class="lg:w-1/2 flex flex-col gap-8">
      {{-- Imagen --}}
      <div class="w-full flex justify-center lg:justify-start">
        @if($evento->imagen)
        <img src="{{ asset('storage/'.$evento->imagen) }}" alt="{{ $evento->nombre }}"
          class="rounded-lg shadow-lg max-w-full object-cover" />
        @else
        <div class="w-64 h-40 bg-gray-200 flex items-center justify-center rounded-lg shadow">
          Sin imagen disponible
        </div>
        @endif
      </div>
    </div>

    {{-- Separación al medio --}}
    <div class="hidden lg:block w-10"></div>

    {{-- Columna derecha (contador, entradas y descripción) --}}
    <div class="lg:w-1/2 flex flex-col gap-6 mt-8 lg:mt-0">

      {{-- Contador dinámico --}}
      <div class="text-center mb-4">
        <span id="countdown" class="inline-block bg-purple-600 text-white px-5 py-3 rounded-lg font-semibold shadow">
          Cargando…
        </span>
      </div>

      {{-- Componente Alpine.js con estado centralizado --}}
      <div x-data="{ 
                entradas: @js($evento->entradas->where('stock_actual', '>', 0)->mapWithKeys(function ($item) {
                    return [$item['id'] => ['qty' => 1, 'isSubmitting' => false]];
                })),
                
                isSubmitting(entradaId) {
                    return this.entradas[entradaId].isSubmitting;
                },
                incrementQty(entradaId, max) {
                    this.entradas[entradaId].qty = Math.min(max, this.entradas[entradaId].qty + 1);
                },
                decrementQty(entradaId) {
                    this.entradas[entradaId].qty = Math.max(1, this.entradas[entradaId].qty - 1);
                },
                
                setSubmitting(entradaId) {
                    console.log('Formulario enviado para entrada ID:', entradaId);
                    this.entradas[entradaId].isSubmitting = true; 
                }
            }">

        {{-- Entradas --}}
        @foreach($evento->entradas as $entrada)
        @if($entrada->stock_actual > 0)
        <form action="{{ route('eventos.comprar.split.store', $evento) }}" method="POST"
          @submit="setSubmitting({{ $entrada->id }})"
          class="bg-white p-5 rounded-xl shadow border border-purple-100">
          @csrf

          {{-- Bloque para mostrar errores de validación --}}
          @if($errors->any())
          <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
            <strong class="font-bold">¡Error!</strong>
            <ul class="mt-2 list-disc list-inside">
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
          @endif

          <input type="hidden" name="entrada_id" value="{{ $entrada->id }}">

          {{-- Nombre y precio --}}
          <div class="flex justify-between mb-1">
            <div class="mb-4">
              <span class="font-bold text-gray-800">Tipo de entrada:</span> <span class="font-medium text-gray-600">{{ $entrada->nombre }}</span>
            </div>
            <span class="font-bold">${{ number_format($entrada->precio,0,',','.') }}</span>
          </div>

          {{-- Stepper cantidad (Correcto: NO se deshabilita) --}}
          <div class="flex justify-center items-center space-x-4 my-6">
            <button type="button" @click="decrementQty({{ $entrada->id }})"
              class="w-10 h-10 bg-purple-100 hover:bg-purple-200 rounded-lg text-purple-700 font-bold text-xl">
              −
            </button>
            <input type="number" name="cantidad" x-model.number="entradas[{{ $entrada->id }}].qty"
              min="1" max="{{ $entrada->stock_actual }}"
              class="w-16 h-10 text-center border border-gray-300 rounded-lg appearance-none" />
            <button type="button" @click="incrementQty({{ $entrada->id }}, {{ $entrada->stock_actual }})"
              class="w-10 h-10 bg-purple-100 hover:bg-purple-200 rounded-lg text-purple-700 font-bold text-xl">
              +
            </button>
          </div>

          {{-- Total y botón Comprar (Correcto: SÍ se deshabilita localmente) --}}
          <div class="flex justify-between items-center">
            <div class="text-gray-700 font-medium">
              Total:
              <span class="font-bold" x-text="`$${(entradas[{{ $entrada->id }}].qty * {{ $entrada->precio }}).toLocaleString('de-DE')}`"></span>
            </div>

            <button type="submit"
              :disabled="isSubmitting({{ $entrada->id }})"
              :class="{'bg-gray-400 cursor-not-allowed': isSubmitting({{ $entrada->id }}), 'bg-green-500 hover:bg-green-600': !isSubmitting({{ $entrada->id }})}"
              class="text-white px-4 py-2 rounded-full font-bold transition-colors duration-200">

              <span x-show="!isSubmitting({{ $entrada->id }})">Comprar</span>
              <span x-show="isSubmitting({{ $entrada->id }})">Procesando...</span>
            </button>
          </div>
        </form>
        @else
        <div class="bg-red-50 text-red-600 rounded-xl p-5 shadow border border-red-100 text-center mb-4">
          Entradas agotadas para: {{ $entrada->nombre }}.
        </div>
        @endif
        @endforeach
      </div>

      {{-- Descripción --}}
      <div class="bg-white p-6 rounded-2xl shadow-lg">
        <h2 class="text-2xl font-bold text-purple-700 mb-3">Acerca del evento</h2>
        <p class="text-gray-800">{{ $evento->descripcion }}</p>
      </div>

    </div>
  </div>
</div>
@endsection

@push('scripts')
{{-- ⭐️ SOLUCIÓN AL PROBLEMA DE NAVEGACIÓN HACIA ATRÁS ⭐️ --}}
{{-- Detecta cuando la página se carga desde la caché de historial (bfcache) y resetea el estado isSubmitting de Alpine --}}
<script>
  window.addEventListener('pageshow', function(event) {
    // 'event.persisted' es true si la página fue cargada desde la caché de historial
    if (event.persisted) {
      // Buscamos el contenedor principal de Alpine.js
      const alpineContainer = document.querySelector('[x-data]');

      // Verificamos que Alpine exista y que el contenedor esté presente
      if (alpineContainer && window.Alpine) {
        // Obtenemos una referencia a los datos reactivos de Alpine
        const alpineData = window.Alpine.raw(alpineContainer.__x.$data);

        // Iteramos sobre todas las entradas para resetear el estado de envío
        for (const id in alpineData.entradas) {
          if (alpineData.entradas[id].isSubmitting) {
            alpineData.entradas[id].isSubmitting = false;
            // Forzamos un re-render del DOM, aunque generalmente Alpine lo hace
            // con el cambio de estado, esto asegura compatibilidad.
            // window.Alpine.refresh(alpineContainer); // Opcional, pero a veces útil
          }
        }
      }
    }
  });
</script>

{{-- Contador dinámico --}}
<script>
  (function() {
    const target = new Date("{{ \Carbon\Carbon::parse($evento->fecha_inicio)->format('Y/m/d H:i:s') }}").getTime();
    const el = document.getElementById('countdown');

    function update() {
      const now = Date.now();
      const diff = target - now;
      if (diff <= 0) {
        el.textContent = '¡El evento ha comenzado!';
        clearInterval(timer);
        return;
      }
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);
      el.textContent = `Faltan ${d} d | ${h} h | ${m} m | ${s} s`;
    }

    update();
    const timer = setInterval(update, 1000);
  })();
</script>
@endpush