<?php

namespace App\Http\Controllers\Saas;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Ações da página da barbearia: status, plano, fatura, limites, funcionalidades, equipe. */
class TenantActionController extends SaasController
{
    public function block(Request $request, string $tenant): RedirectResponse
    {
        $this->write('tenant.blocked', $tenant, fn ($s) => $s->post("tenants/{$tenant}/block", ['motivo' => (string) $request->input('motivo')]));

        return back()->with('success', 'Barbearia bloqueada. Os usuários perdem o acesso imediatamente.');
    }

    public function unblock(string $tenant): RedirectResponse
    {
        $status = $this->write('tenant.unblocked', $tenant, fn ($s) => $s->post("tenants/{$tenant}/unblock"))['status'];

        return $status['status'] === 'suspended'
            ? back()->with('warning', 'Bloqueio removido, mas a barbearia continua suspensa por inadimplência até o pagamento.')
            : back()->with('success', 'Barbearia desbloqueada.');
    }

    public function suspend(Request $request, string $tenant): RedirectResponse
    {
        $this->write('tenant.suspended', $tenant, fn ($s) => $s->post("tenants/{$tenant}/suspend", ['motivo' => (string) $request->input('motivo')]));

        return back()->with('success', 'Barbearia suspensa. Pagamento de fatura não tira esta suspensão; use "Reativar".');
    }

    public function reactivate(string $tenant): RedirectResponse
    {
        $this->write('tenant.reactivated', $tenant, fn ($s) => $s->post("tenants/{$tenant}/reactivate"));

        return back()->with('success', 'Barbearia reativada.');
    }

    public function changePlan(Request $request, string $tenant): RedirectResponse
    {
        $result = $this->write('subscription.plan_changed', $tenant, fn ($s) => $s->post("tenants/{$tenant}/subscription/plan", ['plano_id' => (int) $request->input('plano_id')]));

        return back()->with('success', 'Plano alterado para '.($result['assinatura']['plano']['nome'] ?? '—').'.');
    }

    public function issueInvoice(Request $request, string $tenant): RedirectResponse
    {
        $result = $this->write('invoice.issued', $tenant, fn ($s) => $s->post("tenants/{$tenant}/invoices", ['vencimento' => (string) $request->input('vencimento')]));

        return back()->with('success', "Fatura {$result['fatura']['numero']} emitida.");
    }

    /** Campo vazio = segue o plano; "ilimitado" marcado = sem limite; número = exceção. */
    public function limits(Request $request, string $tenant): RedirectResponse
    {
        $limits = [];
        foreach ((array) $request->input('limites', []) as $key => $row) {
            if (! empty($row['ilimitado'])) {
                $limits[$key] = null;
            } elseif (isset($row['valor']) && $row['valor'] !== '') {
                $limits[$key] = (int) $row['valor'];
            }
        }

        $this->write('tenant.limits_updated', $tenant, fn ($s) => $s->put("tenants/{$tenant}/limits", ['limites' => (object) $limits]));

        return back()->with('success', $limits ? 'Exceções de limite salvas.' : 'Exceções removidas: vale o plano.');
    }

    /** Cada funcionalidade: "plano" (segue o plano), "on" ou "off". */
    public function features(Request $request, string $tenant): RedirectResponse
    {
        $features = [];
        foreach ((array) $request->input('funcionalidades', []) as $key => $value) {
            if (in_array($value, ['on', 'off'], true)) {
                $features[$key] = $value === 'on';
            }
        }

        $this->write('tenant.features_updated', $tenant, fn ($s) => $s->put("tenants/{$tenant}/features", ['funcionalidades' => (object) $features]));

        return back()->with('success', 'Funcionalidades salvas.');
    }

    public function userStatus(Request $request, string $tenant, int $user): RedirectResponse
    {
        $active = $request->boolean('ativo');
        $this->write($active ? 'user.activated' : 'user.deactivated', $tenant.' · usuário #'.$user,
            fn ($s) => $s->post("tenants/{$tenant}/users/{$user}/status", ['ativo' => $active]));

        return back()->with('success', $active ? 'Usuário reativado.' : 'Usuário desativado e desconectado.');
    }

    public function userPassword(string $tenant, int $user): RedirectResponse
    {
        $result = $this->write('user.password_reset', $tenant.' · usuário #'.$user, fn ($s) => $s->post("tenants/{$tenant}/users/{$user}/password"));

        return back()->with('success', 'Senha redefinida. Passe a senha temporária ao usuário por um canal seguro.')
            ->with('temporary_password', ['who' => $result['usuario']['nome'], 'password' => $result['senha_temporaria']]);
    }
}
