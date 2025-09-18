<?php

namespace App\Livewire\Scanner;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class EventSelection extends Component
{
    public $eventos;

    public function mount()
    {
        $user = Auth::user();
        // Cargar los eventos del organizador. Asumo que el modelo User tiene una relación `eventos`
        // o que podemos buscarlos por `organizador_id`.
        $this->eventos = $user->eventos()->where('estado', 'activo')->orderBy('fecha_inicio', 'desc')->get();
    }

    public function prepareForScanning($eventoId)
    {
        $this->dispatch('prepare-scanning', eventoId: $eventoId);
    }

    public function render()
    {
        return view('livewire.scanner.event-selection')
            ->layout('filament-panels::components.layout.index');
    }
}
