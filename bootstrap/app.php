<?php

use App\Http\Middleware\SetApiLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [SetApiLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Mensajes uniformes en español, sin nombres de modelos ni rutas internas.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || $e instanceof ValidationException) {
                return null;
            }

            if ($e instanceof AuthenticationException) {
                return response()->json(['message' => 'No autenticado.'], 401);
            }

            if (! $e instanceof HttpExceptionInterface) {
                return null;
            }

            $status = $e->getStatusCode();
            $message = match ($status) {
                404 => in_array($e->getMessage(), ['La invitación no existe.', 'El archivo no está disponible.'], true)
                    ? $e->getMessage() : 'Recurso no encontrado.',
                405 => 'Método no permitido.',
                413 => 'El archivo supera el tamaño máximo permitido.',
                429 => 'Demasiados intentos. Probá de nuevo en unos minutos.',
                default => $e->getMessage() ?: 'No se pudo completar la solicitud.',
            };

            return response()->json(['message' => $message], $status, $e->getHeaders());
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Los datos enviados no son válidos.', 'errors' => $e->errors()], $e->status);
            }
        });
    })->create();
