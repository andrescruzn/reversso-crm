<?php

declare(strict_types=1);

namespace App\Modules\Users\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Application\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Máx. 5 intentos fallidos por minuto por correo + IP
        $throttleKey = Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Demasiados intentos. Espera {$seconds} segundos y vuelve a intentar."])
                ->withInput($request->only('email', 'remember'));
        }

        $result = $this->authService->login($credentials, $request->boolean('remember'));

        if ($result->isFailure()) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors(['email' => $result->message])->withInput($request->only('email', 'remember'));
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showLogin()
    {
        return Auth::check() ? redirect()->route('dashboard') : view('auth.login');
    }

    public function logout(Request $request)
    {
        // 1. Cierra la sesión en el guard de la Web
        Auth::guard('web')->logout();

        // 2. Invalida la sesión del usuario para borrar los datos
        $request->session()->invalidate();

        // 3. Regenera el token CSRF para el próximo usuario
        $request->session()->regenerateToken();

        // 4. Redirige al login con un mensaje de éxito
        return redirect('/login')->with('status', 'Sesión cerrada correctamente.');
    }
}
