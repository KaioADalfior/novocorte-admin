<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A cada requisição: administrador ativo, com 2FA e dentro do tempo sem
 * atividade. Desativar alguém ou zerar o 2FA dele tira o acesso na hora.
 */
class EnsureAdminIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user();
        $idle = max(5, (int) config('novocorte.security.idle_minutes')) * 60;
        $last = (int) $request->session()->get('last_activity_at', now()->getTimestamp());

        $reason = match (true) {
            ! $admin => null,
            ! $admin->is_active => 'Seu acesso foi desativado.',
            ! $admin->hasTwoFactor() => 'Seu autenticador foi redefinido. Entre de novo para configurá-lo.',
            now()->getTimestamp() - $last > $idle => 'Sessão encerrada por inatividade.',
            default => null,
        };

        if ($admin && $reason) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('warning', $reason);
        }

        $request->session()->put('last_activity_at', now()->getTimestamp());

        if ($admin?->must_change_password && ! $request->routeIs('account.*', 'logout')) {
            return redirect()->route('account.edit')->with('warning', 'Defina uma senha nova antes de continuar.');
        }

        return $next($request);
    }
}
