@section('content')
<div class="max-w-7xl mx-auto px-4 py-10">
    {{-- Título de sección --}}
    <section class="mb-12">
        <h2 class="text-4xl text-center font-bold text-gray-800 pb-4">Próximos eventos</h2>
    </section>

    <div class="space-y-36">
        {{-- Grid de tarjetas --}}
        <section>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 gap-8">
                @forelse($eventos as $evento)
                @php
                if ($evento->es_privado) {
                $url = route('eventos.invitacion', ['slug' => $evento->slug]);
                } elseif ($evento->has_seats) {
                $url = route('eventos.checkout-seats', $evento);
                } else {
                $url = route('eventos.show', $evento);
                }
                @endphp

                <a href="{{ $url }}"
                    class="evento-card bg-white rounded-2xl overflow-hidden shadow-lg border border-gray-100 transition-transform duration-300 hover:-translate-y-2 hover:shadow-xl">
                    {{-- Aquí se ajustan las clases de altura para las imágenes --}}
                    <div class="evento-img w-full h-48 sm:h-56 md:h-64 lg:h-72 overflow-hidden bg-black flex items-center justify-center">
                        <img src="{{ url('storage/' . $evento->imagen) }}"
                            alt="{{ $evento->nombre }}"
                            class="w-full h-full object-cover object-center" />
                    </div>

                    <div class="p-6 flex flex-col h-full">
                        <h3 class="font-semibold text-xl text-gray-900 mb-3">
                            {{ $evento->nombre }}
                        </h3>
                        {{-- **NUEVA LÍNEA**: Agregamos la ubicación --}}
                        <div class="flex items-center text-gray-600 mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.899a2 2 0 01-2.828 0L6.343 16.657a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="text-sm font-medium">{{ $evento->ubicacion }}</span>
                        </div>
                        <div class="mt-auto flex justify-between items-center pt-3 border-t border-gray-200">
                            <span class="text-gray-700 font-medium text-lg">
                                {{ \Carbon\Carbon::parse($evento->fecha_inicio)
                                    ->locale('es')
                                    ->translatedFormat('d M Y') }}
                            </span>
                            @if($evento->es_privado)
                            <span class="text-purple-600 font-bold text-lg">
                                Con Invitación
                            </span>
                            @else
                            <span class="text-purple-600 font-bold text-lg">
                                ${{ number_format($evento->entradas->min('precio'), 0, ',', '.') }}
                            </span>
                            @endif
                        </div>
                    </div>
                </a>
                @empty
                <p class="col-span-full text-center text-gray-500">
                    No hay próximos eventos.
                </p>
                @endforelse
            </div>
        </section>
    </div>

</div> {{-- Cierre del grid de tarjetas --}}git 