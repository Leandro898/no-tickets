<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class CustomAccountWidget extends Widget
{
    protected static string $view = 'filament.widgets.custom-account-widget';

    protected int | string | array $columnSpan = 'full';

    public function getProfileUrl(): string
    {
        return route('filament.admin.pages.my-profile');
    }

    public function getLogoutUrl(): string
    {
        // Esta es la ruta a tu página de logout personalizada
        return route('filament.admin.pages.auth.custom-logout');
    }

    protected function getViewData(): array
    {
        return [
            'user' => Auth::user(),
            'profileUrl' => $this->getProfileUrl(),
            'logoutUrl' => $this->getLogoutUrl(),
        ];
    }
}
