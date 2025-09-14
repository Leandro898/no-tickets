<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Añadimos un log para ver qué credenciales se están intentando usar
        Log::info('Intento de login', ['email' => $request->email]);

        try {
            // Intenta autenticar al usuario
            $request->authenticate();

            // Si la autenticación es exitosa, se ejecutará el resto del código
            Log::info('Autenticación exitosa', ['email' => $request->email]);

            $request->session()->regenerate();

            $user = Auth::user();

            // Aquí está la corrección: usamos el método hasRole() del paquete de Spatie.
            if ($user->hasRole('productor')) {
                Log::info('Usuario es productor, redirigiendo a su panel.', ['id' => $user->id]);
                // Redirigimos a la URL específica que solicitaste.
                return redirect()->intended('admin/eventos');
            }

            Log::info('Usuario no es productor, redirigiendo a la ruta predeterminada.', ['id' => $user->id]);
            return redirect()->intended(route('mis-entradas'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Atrapa el error de validación para entender por qué falla
            Log::error('Fallo de autenticación', [
                'email' => $request->email,
                'error' => $e->getMessage(),
                'errors' => $e->errors()
            ]);
            // Vuelve a lanzar la excepción para que el usuario reciba el mensaje de error
            throw $e;
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
