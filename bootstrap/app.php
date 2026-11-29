<?php

use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\RequireAbility;
use App\Http\Middleware\SecurityHeaders;
use App\Saas\SaasError;
use App\Saas\SaasUnavailable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Atrás do proxy do Easypanel (Traefik): confia nos cabeçalhos X-Forwarded-*
        // só quando vêm da rede interna. Assim o Laravel enxerga HTTPS e o IP real.
        $middleware->trustProxies(
            at: array_filter(array_map('trim', explode(',', (string) (getenv('TRUSTED_PROXIES') ?: '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1')))),
        );

        $middleware->web(append: [SecurityHeaders::class]);

        $middleware->alias([
            'admin.active' => EnsureAdminIsActive::class,
            'can.admin' => RequireAbility::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([SaasError::class]);

        // SaaS fora do ar (ou credencial do painel com problema): tela de aviso,
        // sem quebrar. Em formulário, volta com a mensagem e o que foi digitado.
        $exceptions->render(function (SaasUnavailable $e, Request $request) {
            if (! $request->isMethod('GET')) {
                return back()->withInput($request->except(['password', 'password_confirmation', 'current_password', 'dono_senha']))->with('error', $e->getMessage());
            }

            return response()->view('errors.saas', ['message' => $e->getMessage()], 503);
        });

        // Erro de validação do SaaS vira erro de campo no formulário; os demais, aviso.
        $exceptions->render(function (SaasError $e, Request $request) {
            if ($e->status === 404 && $request->isMethod('GET')) {
                return response()->view('errors.404', [], 404);
            }

            $back = back()->withInput($request->except(['password', 'password_confirmation', 'current_password', 'dono_senha']));

            return $e->isValidation()
                ? $back->withErrors($e->errors)->with('error', 'Confira os campos destacados.')
                : $back->with('error', $e->getMessage());
        });
    })->create();
