<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Saas\SaasClient;
use App\Saas\SaasError;
use App\Saas\SaasUnavailable;
use Illuminate\Console\Command;

/** Confere a ligação com o SaaS e cada credencial do .env (chama /whoami assinado). */
class TestSaasCommand extends Command
{
    protected $signature = 'saas:testar';

    protected $description = 'Testa a conexão com o SaaS e as 4 credenciais da API administrativa';

    public function handle(): int
    {
        $this->line('SaaS: '.config('novocorte.saas_url'));
        $ok = true;

        foreach (array_keys(Admin::roles()) as $role) {
            $probe = new Admin(['name' => 'Teste de conexão (terminal)', 'role' => $role]);
            try {
                $me = SaasClient::for($probe)->get('whoami')['credencial'];
                $this->info(sprintf('  %-10s ok — %s, expira em %d dia(s)', $role, $me['nome'], $me['dias_para_expirar']));
                if ($me['nivel'] !== $role) {
                    $ok = false;
                    $this->error("    A credencial em NC_API_".strtoupper($role)."_* é do nível {$me['nivel']}, não {$role}.");
                }
            } catch (SaasUnavailable|SaasError $e) {
                $ok = false;
                $this->error(sprintf('  %-10s falhou — %s', $role, $e->getMessage()));
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
