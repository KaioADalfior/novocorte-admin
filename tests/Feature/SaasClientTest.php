<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Saas\SaasClient;
use App\Saas\SaasError;
use App\Saas\SaasUnavailable;
use App\Saas\Signature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SaasClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_call_is_signed_with_the_credential_of_the_admin_profile(): void
    {
        $admin = Admin::factory()->role('financeiro')->withTwoFactor()->create(['name' => 'Bia Lima']);
        Http::fake(['*' => Http::response(['ok' => true])]);

        SaasClient::for($admin)->get('invoices', ['status' => 'pending', 'barbearia' => 'abc']);
        SaasClient::for($admin)->post('invoices/FAT-1/pay', ['paga_em' => '2026-11-28', 'forma_pagamento' => 'pix'], 'chave-idem-123');

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request) use ($admin) {
            $uri = parse_url($request->url());
            $canonical = Signature::canonical(
                $request->method(), $uri['path'], $uri['query'] ?? null,
                $request->header('X-NC-Timestamp')[0], $request->header('X-NC-Nonce')[0],
                $request->header('X-NC-Actor')[0], $request->body(),
            );

            return $request->hasHeader('Authorization', 'Bearer nct_financeiro')
                && hash_equals(hash_hmac('sha256', $canonical, 'ncs_financeiro'), $request->header('X-NC-Signature')[0])
                && rawurldecode($request->header('X-NC-Actor')[0]) === 'Bia Lima (#'.$admin->id.')';
        });
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->hasHeader('Idempotency-Key', 'chave-idem-123')
            && $r['forma_pagamento'] === 'pix');
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_contains($r->url(), '?barbearia=abc&status=pending'));
    }

    public function test_each_profile_uses_its_own_token(): void
    {
        Http::fake(['*' => Http::response([])]);
        foreach (['leitura', 'operacao', 'financeiro', 'plataforma'] as $role) {
            SaasClient::for(Admin::factory()->role($role)->make())->get('whoami');
            Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer nct_'.$role));
        }
    }

    public function test_errors_are_translated(): void
    {
        $admin = Admin::factory()->make();

        Http::fake(['*/validacao' => Http::response(['code' => 'validacao', 'detail' => 'Corrija', 'erros' => ['nome' => ['Obrigatório.']]], 422),
            '*/regra' => Http::response(['code' => 'fatura_fechada', 'detail' => 'Esta fatura não está em aberto.'], 409),
            '*/quebrado' => Http::response(['code' => 'erro_interno'], 500),
            '*/sem-credencial' => Http::response(['code' => 'token_expirado'], 401),
        ]);

        try {
            SaasClient::for($admin)->post('validacao', []);
            $this->fail('Esperava SaasError');
        } catch (SaasError $e) {
            $this->assertTrue($e->isValidation());
            $this->assertSame(['nome' => ['Obrigatório.']], $e->errors);
        }

        $this->expectExceptionMessageMatches('/fatura não está em aberto/');
        try {
            SaasClient::for($admin)->post('quebrado');
        } catch (SaasUnavailable $e) {
            $this->assertStringContainsString('erro interno', $e->getMessage());
        }
        try {
            SaasClient::for($admin)->get('sem-credencial');
        } catch (SaasUnavailable $e) {
            $this->assertStringContainsString('api:rotacionar', $e->getMessage());
        }
        SaasClient::for($admin)->post('regra');
    }

    public function test_missing_credential_never_calls_the_saas(): void
    {
        config(['novocorte.credentials.leitura.token' => null]);
        Http::fake();

        $this->expectException(SaasUnavailable::class);
        try {
            SaasClient::for(Admin::factory()->role('leitura')->make())->get('whoami');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_panel_has_no_connection_to_the_saas_database(): void
    {
        $connections = config('database.connections');
        $this->assertArrayNotHasKey('legacy', $connections);
        foreach ($connections as $name => $conn) {
            $this->assertNotSame('barbersaas', $conn['database'] ?? null, "Conexão {$name} aponta para o banco do SaaS.");
        }
    }
}
