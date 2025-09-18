<div>
    <div class="max-w-4xl mx-auto py-10 sm:px-6 lg:px-8">
        <div class="bg-white shadow-xl rounded-lg">
            <div class="p-6 sm:px-10 border-b border-gray-200">
                <h1 class="text-2xl font-bold text-gray-800">Seleccionar Evento para Escanear</h1>
                <p class="mt-2 text-gray-600">Elige un evento para descargar las entradas y comenzar a escanear en modo offline.</p>
            </div>

            <div class="p-6 sm:px-10">
                @if($eventos->isEmpty())
                    <p class="text-center text-gray-500">No tienes eventos publicados para escanear.</p>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach($eventos as $evento)
                            <li class="py-4 flex items-center justify-between">
                                <div>
                                    <h2 class="text-lg font-semibold text-gray-900">{{ $evento->nombre }}</h2>
                                    <p class="text-sm text-gray-600">
                                        {{ $evento->fecha_inicio->format('d/m/Y') }} - {{ $evento->ubicacion }}
                                    </p>
                                </div>
                                <button 
                                    wire:click="prepareForScanning({{ $evento->id }})"
                                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300 ease-in-out"
                                    >
                                    Preparar para Escanear
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
