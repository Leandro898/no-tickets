<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class CustomLogout extends Page
{
    // Oculta esta página de la navegación de Filament ya que solo se usa para el logout.
    protected static bool $shouldRegisterNavigation = false;

    // La URL de esta página será /admin/logout-custom
    protected static ?string $slug = 'logout-custom';
    protected static ?string $navigationLabel = 'Cerrar Sesión';
    protected static ?string $navigationIcon = 'heroicon-o-arrow-left-on-rectangle';

    /**
     * Handle the user logout and redirect.
     *
     * @return RedirectResponse
     */
    public function mount(): RedirectResponse
    {
        try {
            Auth::guard('web')->logout();
            session()->invalidate();
            session()->regenerateToken();

            Log::info('Usuario ha cerrado sesión');

            return redirect('/');
        } catch (\Exception $e) {
            Log::error('Error al cerrar sesión', ['error' => $e->getMessage()]);
            // En caso de error, todavía intentamos redirigir
            return redirect('/');
        }
    }
}
