<?php

namespace App\Filament\Resources\EventoResource\Pages;

use App\Filament\Resources\EntradaResource;
use App\Filament\Resources\EventoResource;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\HtmlString;
use Filament\Forms\Actions;
use Filament\Notifications\Notification;

class CreateEvento extends CreateRecord
{
    protected static string $resource = EventoResource::class;

    protected function getRedirectUrl(): string
    {
        if ($this->record->es_privado) {
            return EventoResource::getUrl('detalles', ['record' => $this->record]);
        }

        return EntradaResource::getUrl('manage-entradas', [
            'slug'      => $this->record->slug,
            'has_seats' => $this->record->has_seats ? 1 : 0,
        ]);
    }



        protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->title('Evento Creado')
            ->success();
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getTitle(): string
    {
        return 'Crear Evento';
    }

    public static function canCreateAnother(): bool
    {
        return false;
    }

    /**
     * Los "header actions" son los botones que aparecen junto al título.
     */
    protected function getActions(): array
    {
        return [
            Action::make('back')
                ->label('Volver a Eventos')
                ->icon('heroicon-o-arrow-left')
                ->url($this->getResource()::getUrl('index')),
        ];
    }
    
}
