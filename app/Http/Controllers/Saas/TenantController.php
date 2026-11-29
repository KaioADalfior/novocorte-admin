<?php

namespace App\Http\Controllers\Saas;

use App\Support\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TenantController extends SaasController
{
    public function index(Request $request): View
    {
        $filters = $request->only(['busca', 'status', 'plano_id', 'page']);
        $plans = auth()->user()->allows('planos:ler') ? $this->saas()->get('plans')['dados'] ?? [] : [];

        return view('tenants.index', [
            'page' => $this->saas()->get('tenants', $filters + ['por_pagina' => 15]),
            'filters' => $filters,
            'plans' => $plans,
        ]);
    }

    public function create(): View
    {
        return view('tenants.create', [
            'plans' => collect($this->saas()->get('plans')['dados'] ?? [])->where('ativo', true)->values()->all(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->payload($request, ['nome', 'slug', 'razao_social', 'documento', 'email', 'telefone', 'cor', 'fuso_horario', 'plano_id', 'dono_nome', 'dono_email', 'dono_telefone', 'dono_senha']);
        if (isset($data['plano_id'])) {
            $data['plano_id'] = (int) $data['plano_id'];
        }
        $key = preg_match('/^[A-Za-z0-9\-]{8,100}$/', (string) $request->input('idempotency_key')) ? $request->input('idempotency_key') : null;

        $result = $this->write('tenant.created', $data['nome'] ?? '—', fn ($saas) => $saas->post('tenants', $data, $key));
        $uuid = $result['barbearia']['uuid'];

        $redirect = redirect()->route('tenants.show', $uuid)->with('success', "{$result['barbearia']['nome']} cadastrada.");

        return $result['senha_temporaria']
            ? $redirect->with('temporary_password', ['who' => $result['dono']['email'], 'password' => $result['senha_temporaria'], 'login' => $result['endereco_login']])
            : $redirect;
    }

    public function show(string $tenant): View
    {
        $admin = auth()->user();
        $saas = $this->saas();
        $data = $saas->get("tenants/{$tenant}")['barbearia'];

        return view('tenants.show', [
            'tenant' => $data,
            'users' => $saas->get("tenants/{$tenant}/users")['dados'] ?? [],
            'invoices' => $admin->allows('cobranca:ler') ? $saas->get('invoices', ['barbearia' => $tenant, 'por_pagina' => 12])['dados'] ?? [] : [],
            'history' => $admin->allows('auditoria:ler') ? $saas->get('audit-logs', ['barbearia' => $tenant, 'por_pagina' => 10])['dados'] ?? [] : [],
            'metrics' => $admin->allows('metricas:ler') ? $saas->get("tenants/{$tenant}/metrics") : null,
            'features' => $saas->get("tenants/{$tenant}/usage")['funcionalidades'] ?? [],
            'plans' => $admin->allows('planos:ler') ? collect($saas->get('plans')['dados'] ?? [])->where('ativo', true)->values()->all() : [],
        ]);
    }

    public function edit(string $tenant): View
    {
        return view('tenants.edit', [
            'tenant' => $this->saas()->get("tenants/{$tenant}")['barbearia'],
            'contact' => auth()->user()->allows('tenants:contato') ? $this->saas()->get("tenants/{$tenant}/contato")['barbearia'] : null,
        ]);
    }

    public function update(Request $request, string $tenant): RedirectResponse
    {
        $fields = ['nome', 'slug', 'razao_social', 'cor', 'fuso_horario'];
        // Contatos só são enviados por quem pode vê-los (senão apagaria o que não viu).
        if (auth()->user()->allows('tenants:contato')) {
            $fields = [...$fields, 'documento', 'email', 'telefone'];
        }
        $data = $this->payload($request, $fields, keepEmpty: ['razao_social', 'documento', 'email', 'telefone']);

        $result = $this->write('tenant.updated', $tenant, fn ($saas) => $saas->patch("tenants/{$tenant}", $data));

        return redirect()->route('tenants.show', $tenant)->with('success', $result['campos_alterados'] ? 'Dados atualizados.' : 'Nada mudou.');
    }

    /** Contato: só com permissão própria; fica na auditoria do painel e do SaaS. */
    public function contact(string $tenant): View
    {
        $data = $this->saas()->get("tenants/{$tenant}/contato");
        AdminAudit::log('saas.contact_viewed', $tenant);

        return view('tenants.contact', ['contact' => $data, 'tenant' => $this->saas()->get("tenants/{$tenant}")['barbearia']]);
    }

    /** Só os campos conhecidos; vazio vira null (ou some, se não puder ser limpo). */
    private function payload(Request $request, array $fields, array $keepEmpty = []): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (! $request->has($field)) {
                continue;
            }
            $value = $request->input($field);
            $value = is_string($value) ? trim($value) : $value;
            if ($value === '' || $value === null) {
                if (in_array($field, $keepEmpty, true)) {
                    $out[$field] = null;
                }

                continue;
            }
            $out[$field] = $value;
        }

        return $out;
    }
}
