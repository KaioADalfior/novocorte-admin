<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Saas\SaasClient;
use App\Saas\SaasError;
use App\Saas\SaasUnavailable;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

/**
 * Teste de contrato contra o SaaS DE VERDADE (só leitura, não altera nada):
 * chama cada endpoint que as telas do painel usam e confere se a resposta
 * tem os campos que as telas leem. Rode depois de atualizar qualquer um
 * dos dois projetos.
 */
class SaasContractCommand extends Command
{
    protected $signature = 'saas:contrato';

    protected $description = 'Confere se as respostas do SaaS têm tudo o que as telas do painel usam (somente leitura)';

    private int $failures = 0;

    public function handle(): int
    {
        $saas = SaasClient::for(new Admin(['name' => 'Teste de contrato (terminal)', 'role' => 'plataforma']));

        try {
            $tenants = $this->check($saas, 'tenants', [], ['dados', 'pagina.atual', 'pagina.ultima', 'pagina.total']);
            $uuid = $tenants['dados'][0]['uuid'] ?? null;
            if ($uuid) {
                $this->check($saas, 'tenants', [], ['dados.0.uuid', 'dados.0.nome', 'dados.0.slug', 'dados.0.status', 'dados.0.criada_em']);
                $this->check($saas, "tenants/{$uuid}", [], [
                    'barbearia.uuid', 'barbearia.nome', 'barbearia.slug', 'barbearia.status', 'barbearia.fuso_horario', 'barbearia.cor',
                    'barbearia.status_detalhe.motivo', 'barbearia.status_detalhe.suspensa_por_inadimplencia',
                    'barbearia.uso.staff.uso', 'barbearia.uso.staff.limite', 'barbearia.uso.clients.uso', 'barbearia.uso.appointments_per_month.uso',
                    'barbearia.excecoes.limites', 'barbearia.excecoes.funcionalidades',
                    'barbearia.catalogo.no_ar', 'barbearia.catalogo.recurso_liberado', 'barbearia.catalogo.identificador', 'barbearia.catalogo.agendamentos_online_mes',
                ]);
                $this->check($saas, "tenants/{$uuid}/users", [], ['dados']);
                $this->check($saas, "tenants/{$uuid}/usage", [], ['uso', 'funcionalidades']);
                $this->check($saas, "tenants/{$uuid}/metrics", [], ['agendamentos_no_mes.total', 'agendamentos_no_mes.concluidos', 'profissionais_ativos']);
                $this->check($saas, "tenants/{$uuid}/status", [], ['status.status', 'status.acesso_liberado']);
                $this->check($saas, "tenants/{$uuid}/subscription", [], ['faturas_em_aberto']);
            } else {
                $this->warn('  Nenhuma barbearia cadastrada: as telas de detalhe não foram conferidas.');
            }

            $this->check($saas, 'health', [], ['status', 'banco', 'rotina_diaria.atrasada', 'horario']);
            $this->check($saas, 'whoami', [], ['credencial.nivel', 'credencial.dias_para_expirar', 'credencial.expira_em']);
            $this->check($saas, 'metrics/overview', [], ['barbearias.total', 'barbearias.por_status', 'barbearias.novas_30_dias', 'receita_mensal_recorrente_centavos', 'assinaturas_em_teste', 'agendamentos_no_mes', 'usuarios_ativos_30_dias']);
            $this->check($saas, 'plans', [], ['dados']);
            $this->check($saas, 'invoices', [], ['dados', 'pagina', 'totais.em_aberto_centavos', 'totais.vencidas_centavos', 'totais.pagas_no_mes_centavos']);
            $this->check($saas, 'audit-logs', [], ['dados', 'pagina', 'acoes']);
            $this->check($saas, 'login-lockouts', [], ['ativos', 'recentes']);
            $this->check($saas, 'releases', [], ['dados', 'pagina', 'proxima_versao']);
            $this->check($saas, 'settings', [], ['configuracoes.nome_plataforma', 'configuracoes.dias_teste', 'configuracoes.dias_tolerancia']);
        } catch (SaasUnavailable|SaasError $e) {
            $this->error('Falhou: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($this->failures) {
            $this->error("{$this->failures} endpoint(s) fora do contrato. Atualize os dois projetos juntos.");

            return self::FAILURE;
        }
        $this->info('Contrato ok: o SaaS responde tudo o que o painel usa.');

        return self::SUCCESS;
    }

    private function check(SaasClient $saas, string $path, array $query, array $keys): array
    {
        $data = $saas->get($path, $query);
        $missing = array_values(array_filter($keys, fn ($k) => ! Arr::has($data, $k)));

        if ($missing) {
            $this->failures++;
            $this->error("  {$path}: faltam ".implode(', ', $missing));
        } else {
            $this->line("  <info>ok</info> {$path}");
        }

        return $data;
    }
}
