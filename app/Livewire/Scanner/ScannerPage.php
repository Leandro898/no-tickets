<?php

namespace App\Livewire\Scanner;

use Livewire\Component;

class ScannerPage extends Component
{
    public function render()
    {
        return view('livewire.scanner.scanner-page')
            ->layout('filament-panels::components.layout.index');
    }
}
