<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permissão do perfil, conferida no SERVIDOR do painel (esconder o botão não
 * basta). O SaaS confere de novo pela credencial. Uso: ->middleware('can.admin:tenants:status')
 * e 'can.admin:owner' para telas só do dono da plataforma.
 */
class RequireAbility
{
    public function handle(Request $request, Closure $next, string ...$parts): Response
    {
        $ability = implode(':', $parts);
        $admin = $request->user();

        $allowed = $ability === 'owner' ? $admin?->isOwner() : $admin?->allows($ability);
        abort_unless($allowed, 403, 'Seu perfil não permite esta ação.');

        return $next($request);
    }
}
