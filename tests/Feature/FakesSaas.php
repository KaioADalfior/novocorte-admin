<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

/** Respostas de exemplo da API administrativa (mesmo formato do SaaS real). */
trait FakesSaas
{
    protected string $uuid = '6f1c1a8e-2b3c-4d5e-8f90-123456789abc';

    protected function tenantPayload(array $over = []): array
    {
        $usage = fn ($u, $l, $e = false) => ['uso' => $u, 'limite' => $l, 'excecao' => $e];

        return array_replace_recursive([
            'uuid' => $this->uuid, 'nome' => 'Barbearia do Zé', 'slug' => 'barbearia-do-ze', 'status' => 'active', 'status_rotulo' => 'Ativa',
            'plano' => ['id' => 1, 'nome' => 'Profissional'], 'assinatura_status' => 'trialing', 'criada_em' => '2026-11-01T10:00:00-03:00',
            'razao_social' => null, 'fuso_horario' => 'America/Sao_Paulo', 'cor' => '#4f46e5',
            'status_detalhe' => ['status' => 'active', 'rotulo' => 'Ativa', 'acesso_liberado' => true, 'motivo' => null, 'bloqueada_em' => null, 'suspensa_em' => null, 'suspensa_por_inadimplencia' => false],
            'assinatura' => ['plano' => ['id' => 1, 'nome' => 'Profissional'], 'status' => 'trialing', 'status_rotulo' => 'Período de teste', 'teste_ate' => '2026-11-15T10:00:00-03:00', 'periodo_inicio' => null, 'periodo_fim' => null, 'tolerancia_ate' => null],
            'uso' => ['staff' => $usage(2, 5), 'clients' => $usage(40, 3000), 'appointments_per_month' => $usage(120, null), 'services' => $usage(8, null)],
            'excecoes' => ['limites' => [], 'funcionalidades' => []],
            'catalogo' => ['ligado' => false, 'no_ar' => false, 'recurso_liberado' => false, 'identificador' => null, 'link' => null, 'agendamentos_online_mes' => 0],
            'atualizada_em' => '2026-11-20T10:00:00-03:00',
        ], $over);
    }

    protected function page(array $items, ?int $total = null): array
    {
        return ['dados' => $items, 'pagina' => ['atual' => 1, 'por_pagina' => 20, 'total' => $total ?? count($items), 'ultima' => 1]];
    }

    protected function invoice(array $over = []): array
    {
        return $over + ['numero' => 'FAT-202611-00001', 'barbearia' => ['uuid' => $this->uuid, 'nome' => 'Barbearia do Zé'], 'valor_centavos' => 9990, 'moeda' => 'BRL',
            'status' => 'pending', 'status_rotulo' => 'Em aberto', 'vencimento' => '2026-12-05', 'periodo_inicio' => null, 'periodo_fim' => null, 'paga_em' => null, 'forma_pagamento' => null];
    }

    protected function plan(array $over = []): array
    {
        return $over + ['id' => 1, 'nome' => 'Profissional', 'slug' => 'profissional', 'descricao' => null, 'preco_centavos' => 9990, 'moeda' => 'BRL', 'periodicidade' => 'monthly',
            'dias_teste' => 14, 'limites' => ['staff' => 5, 'clients' => 3000, 'appointments_per_month' => null, 'services' => null],
            'funcionalidades' => ['reports_pdf' => true, 'commissions' => true, 'custom_roles' => false, 'online_booking' => false, 'whatsapp_booking' => false], 'ativo' => true, 'publico' => true, 'ordem' => 1, 'assinaturas_ativas' => 3];
    }

    /** SaaS falso que responde a todas as leituras do painel. */
    protected function fakeSaas(array $overrides = []): void
    {
        $u = $this->uuid;
        Http::fake($overrides + [
            '*/api/admin/v1/health' => Http::response(['status' => 'ok', 'versao' => 'v1.0.3', 'banco' => 'ok', 'fila' => ['pendentes' => 0, 'falhas' => 0], 'rotina_diaria' => ['ultima_execucao' => now()->toIso8601String(), 'atrasada' => false], 'horario' => now()->toIso8601String()]),
            '*/api/admin/v1/whoami' => Http::response(['credencial' => ['id' => 'x', 'nome' => 'Painel', 'nivel' => 'plataforma', 'nivel_rotulo' => 'Plataforma', 'permissoes' => [], 'expira_em' => now()->addDays(80)->toIso8601String(), 'dias_para_expirar' => 80], 'administrador' => 'Ana']),
            '*/api/admin/v1/metrics/overview' => Http::response(['barbearias' => ['total' => 1, 'por_status' => ['active' => 1, 'blocked' => 0, 'suspended' => 0, 'canceled' => 0], 'novas_30_dias' => 1], 'receita_mensal_recorrente_centavos' => 9990, 'assinaturas_em_teste' => 1, 'agendamentos_no_mes' => 120, 'usuarios_ativos_30_dias' => 3]),
            "*/api/admin/v1/tenants/{$u}/users" => Http::response(['dados' => [['id' => 7, 'nome' => 'Zé Dono', 'papeis' => ['Proprietário'], 'status' => 'active', 'ultimo_acesso' => null]]]),
            "*/api/admin/v1/tenants/{$u}/metrics" => Http::response(['barbearia' => ['uuid' => $u, 'nome' => 'Barbearia do Zé'], 'profissionais_ativos' => 2, 'clientes_ativos' => 40, 'servicos_ativos' => 8, 'usuarios' => 2, 'agendamentos_no_mes' => ['total' => 120, 'concluidos' => 90, 'cancelados' => 10, 'ausencias' => 2], 'ultimo_acesso' => null]),
            "*/api/admin/v1/tenants/{$u}/usage" => Http::response(['uso' => [], 'funcionalidades' => ['reports_pdf' => ['liberada' => true, 'excecao' => false], 'commissions' => ['liberada' => true, 'excecao' => false], 'custom_roles' => ['liberada' => false, 'excecao' => false], 'online_booking' => ['liberada' => false, 'excecao' => false], 'whatsapp_booking' => ['liberada' => false, 'excecao' => false]]]),
            "*/api/admin/v1/tenants/{$u}/contato" => Http::response(['barbearia' => ['email' => 'ze@barbearia.dev', 'telefone' => '(11) 3333-4444', 'documento' => null], 'dono' => ['nome' => 'Zé Dono', 'email' => 'dono@ze.dev', 'telefone' => null]]),
            "*/api/admin/v1/tenants/{$u}" => Http::response(['barbearia' => $this->tenantPayload()]),
            '*/api/admin/v1/tenants*' => Http::response($this->page([$this->tenantPayload()])),
            '*/api/admin/v1/plans' => Http::response(['dados' => [$this->plan()]]),
            '*/api/admin/v1/invoices*' => Http::response($this->page([$this->invoice()]) + ['totais' => ['em_aberto_centavos' => 9990, 'vencidas_centavos' => 0, 'pagas_no_mes_centavos' => 0]]),
            '*/api/admin/v1/audit-logs*' => Http::response($this->page([['id' => 1, 'acao' => 'tenant.blocked', 'acao_rotulo' => 'Barbearia bloqueada', 'quem' => 'Painel: Ana (#1)', 'barbearia' => ['uuid' => $u, 'nome' => 'Barbearia do Zé'], 'registro' => 'tenant #1', 'detalhes' => ['reason' => 'teste'], 'quando' => now()->toIso8601String()]]) + ['acoes' => ['tenant.blocked' => 'Barbearia bloqueada']]),
            '*/api/admin/v1/login-lockouts' => Http::response(['ativos' => [['id' => 3, 'login' => 'jo***@x.dev', 'ip' => '187.45.10.*', 'tentativas' => 5, 'bloqueado_ate' => now()->addMinutes(9)->toIso8601String(), 'liberado_em' => null]], 'recentes' => []]),
            '*/api/admin/v1/releases*' => Http::response($this->page([['id' => 2, 'versao' => 'v1.0.3', 'descricao' => 'Agenda nova', 'publicada_em' => now()->toIso8601String()]]) + ['proxima_versao' => 'v1.0.4']),
            '*/api/admin/v1/settings' => Http::response(['configuracoes' => ['nome_plataforma' => 'Novo Corte', 'email_suporte' => null, 'telefone_suporte' => null, 'dias_teste' => 14, 'dias_tolerancia' => 7]]),
        ]);
    }
}
