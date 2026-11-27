<?php

use App\Common\Http\Middleware\EnsureUserIsActive;
use App\Common\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // REGISTRO DEL ALIAS PARA TUS RUTAS
        $middleware->alias([
            'role'   => RoleMiddleware::class,
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Sesión expirada / token CSRF vencido (419).
        // Laravel convierte TokenMismatchException en HttpException(419) ANTES de
        // llamar a los callbacks, por eso se captura HttpException y no el original.
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['msg' => 'Sesión expirada.', 'errorCode' => 419], 419);
            }

            $input = $request->except(['_token', '_method', 'password', 'password_confirmation', 'current_password']);

            // Sigue logueado (token viejo en una pestaña abierta): volver al formulario con lo escrito.
            if (auth()->check()) {
                return redirect()->back()
                    ->withInput($input)
                    ->with('error', 'La página llevaba mucho tiempo abierta. Revisa los datos y vuelve a enviar.');
            }

            // Sesión vencida: al iniciar sesión, volver a la pantalla donde estaba.
            session()->put('url.intended', url()->previous());

            return redirect()->route('login')
                ->with('error', 'Tu sesión se venció. Inicia sesión otra vez para continuar.');
        });
    })->create();
