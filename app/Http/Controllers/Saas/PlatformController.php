<?php

namespace App\Http\Controllers\Saas;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Auditoria do SaaS, logins bloqueados, versões e configurações da plataforma. */
class PlatformController extends SaasController
{
    public function audit(Request $request): View
    {
        $filters = $request->only(['barbearia', 'acao', 'de', 'ate', 'page']);
        $page = $this->saas()->get('audit-logs', $filters + ['por_pagina' => 30]);

        return view('audit.index', [
            'page' => $page,
            'filters' => $filters,
            'actions' => $page['acoes'] ?? [],
            'tenants' => auth()->user()->allows('tenants:ler') ? $this->tenantOptions() : [],
        ]);
    }

    public function lockouts(): View
    {
        return view('lockouts.index', $this->saas()->get('login-lockouts'));
    }

    public function releaseLockout(int $lockout): RedirectResponse
    {
        $this->write('auth.unlocked', 'bloqueio #'.$lockout, fn ($s) => $s->delete("login-lockouts/{$lockout}"));

        return back()->with('success', 'Login desbloqueado.');
    }

    public function releaseAllLockouts(): RedirectResponse
    {
        $count = $this->write('auth.unlocked_all', 'todos', fn ($s) => $s->delete('login-lockouts'))['liberados'] ?? 0;

        return back()->with('success', $count ? "{$count} login(s) desbloqueado(s)." : 'Não havia logins bloqueados.');
    }

    public function releases(Request $request): View
    {
        return view('releases.index', $this->saas()->get('releases', $request->only('page')));
    }

    public function storeRelease(Request $request): RedirectResponse
    {
        $date = (string) $request->input('data');
        $time = (string) $request->input('hora');
        $result = $this->mapErrors(['publicada_em' => 'data'], fn () => $this->write('release.created', (string) $request->input('versao'), fn ($s) => $s->post('releases', [
            'versao' => $request->filled('versao') ? (string) $request->input('versao') : null,
            'descricao' => (string) $request->input('descricao'),
            'publicada_em' => trim($date.' '.$time),
        ])));

        return back()->with('success', "Versão {$result['versao']['versao']} registrada.");
    }

    public function destroyRelease(int $release): RedirectResponse
    {
        $result = $this->write('release.deleted', 'versão #'.$release, fn ($s) => $s->delete("releases/{$release}"));

        return back()->with('success', "Versão {$result['removida']} removida.");
    }

    public function settings(): View
    {
        return view('settings', ['settings' => $this->saas()->get('settings')['configuracoes']]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->write('platform.settings_updated', 'configurações', fn ($s) => $s->put('settings', [
            'nome_plataforma' => (string) $request->input('nome_plataforma'),
            'email_suporte' => $request->filled('email_suporte') ? (string) $request->input('email_suporte') : null,
            'telefone_suporte' => $request->filled('telefone_suporte') ? (string) $request->input('telefone_suporte') : null,
            'dias_teste' => (int) $request->input('dias_teste'),
            'dias_tolerancia' => (int) $request->input('dias_tolerancia'),
        ]));

        return back()->with('success', 'Configurações salvas.');
    }
}
