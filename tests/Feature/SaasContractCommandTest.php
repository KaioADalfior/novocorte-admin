<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SaasContractCommandTest extends TestCase
{
    use FakesSaas, RefreshDatabase;

    public function test_contract_passes_with_the_shapes_the_screens_use_and_only_reads(): void
    {
        $this->fakeSaas([
            "*/api/admin/v1/tenants/{$this->uuid}/status" => Http::response(['status' => ['status' => 'active', 'acesso_liberado' => true]]),
            "*/api/admin/v1/tenants/{$this->uuid}/subscription" => Http::response(['assinatura' => null, 'faturas_em_aberto' => 0]),
        ]);

        $this->artisan('saas:contrato')->expectsOutputToContain('Contrato ok')->assertSuccessful();
        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
    }

    public function test_contract_fails_when_a_field_is_missing(): void
    {
        $this->fakeSaas(['*/api/admin/v1/settings' => Http::response(['configuracoes' => ['nome_plataforma' => 'X']])]);

        $this->artisan('saas:contrato')->expectsOutputToContain('settings: faltam')->assertFailed();
    }
}
