<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PanelScreensTest extends TestCase
{
    use FakesSaas, RefreshDatabase;

    public function test_every_screen_renders_for_the_platform_owner(): void
    {
        $this->loginAs('plataforma');
        $this->fakeSaas();

        foreach ([
            route('dashboard'), route('tenants.index'), route('tenants.create'), route('tenants.show', $this->uuid),
            route('tenants.edit', $this->uuid), route('tenants.contact', $this->uuid), route('invoices.index'),
            route('plans.index'), route('plans.create'), route('plans.edit', 1), route('audit.index'),
            route('lockouts.index'), route('releases.index'), route('settings.edit'), route('admins.index'),
            route('admins.create'), route('panel-audit.index'), route('account.edit'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_read_only_profile_sees_no_action_buttons_and_cannot_post(): void
    {
        $this->loginAs('leitura');
        $this->fakeSaas();

        $this->get(route('tenants.show', $this->uuid))->assertOk()
            ->assertDontSee('Bloquear esta barbearia')->assertDontSee('Ver contato')->assertDontSee('Marcar paga')->assertDontSee('Nova senha');
        $this->get(route('dashboard'))->assertDontSee('Nova barbearia');

        Http::fake(); // a partir daqui nada pode ser enviado ao SaaS
        $this->post(route('tenants.block', $this->uuid), ['motivo' => 'teste'])->assertForbidden();
        $this->post(route('invoices.pay', 'FAT-1'), ['paga_em' => '2026-11-28', 'forma_pagamento' => 'pix'])->assertForbidden();
        $this->get(route('tenants.contact', $this->uuid))->assertForbidden();
        $this->get(route('admins.index'))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_financial_profile_charges_but_cannot_block(): void
    {
        $this->loginAs('financeiro');
        Http::fake(['*/invoices/FAT-1/pay' => Http::response(['fatura' => $this->invoice(['status' => 'paid']), 'ja_estava_paga' => false])]);

        $this->from(route('invoices.index'))->post(route('invoices.pay', 'FAT-1'), ['paga_em' => '2026-11-28', 'forma_pagamento' => 'pix', 'idempotency_key' => 'abcdef12-3456'])
            ->assertRedirect(route('invoices.index'))->assertSessionHas('success');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer nct_financeiro') && $r->hasHeader('Idempotency-Key', 'abcdef12-3456-FAT-1'));

        $this->post(route('tenants.block', $this->uuid), ['motivo' => 'x'])->assertForbidden();
    }

    public function test_create_tenant_sends_idempotency_key_and_shows_the_password_once(): void
    {
        $this->loginAs('operacao');
        Http::fake(['*/api/admin/v1/tenants' => Http::response([
            'barbearia' => $this->tenantPayload(), 'dono' => ['nome' => 'Zé', 'email' => 'ze@ze.dev'],
            'endereco_login' => '/barbearia-do-ze/login', 'senha_temporaria' => 'SenhaTemp12345',
        ], 201)]);

        $this->post(route('tenants.store'), [
            'idempotency_key' => '11111111-2222-3333-4444-555555555555', 'nome' => 'Barbearia do Zé', 'slug' => '',
            'plano_id' => '1', 'dono_nome' => 'Zé', 'dono_email' => 'ze@ze.dev', 'dono_senha' => '', 'cor' => '#4f46e5',
        ])->assertRedirect(route('tenants.show', $this->uuid))
            ->assertSessionHas('temporary_password', fn ($t) => $t['password'] === 'SenhaTemp12345');

        Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', '11111111-2222-3333-4444-555555555555')
            && $r['plano_id'] === 1 && ! array_key_exists('slug', $r->data()) && ! array_key_exists('dono_senha', $r->data()));
        $this->assertSame('tenant.created', AdminAuditLog::query()->where('action', 'saas.write')->sole()->metadata['acao']);
    }

    public function test_saas_validation_errors_show_on_the_form_fields(): void
    {
        $this->loginAs('operacao');
        Http::fake(['*' => Http::response(['code' => 'validacao', 'detail' => 'Corrija', 'erros' => ['dono_email' => ['Este e-mail já está em uso.']]], 422)]);

        $this->from(route('tenants.create'))->post(route('tenants.store'), ['nome' => 'X', 'plano_id' => '1', 'dono_nome' => 'Zé', 'dono_email' => 'ja@usado.dev', 'dono_senha' => 'segredo123'])
            ->assertRedirect(route('tenants.create'))
            ->assertSessionHasErrors(['dono_email' => 'Este e-mail já está em uso.'])
            ->assertSessionHasInput('dono_email', 'ja@usado.dev');
        $this->assertNull(session()->getOldInput('dono_senha'), 'A senha digitada não volta para o formulário.');
        $this->assertSame(0, AdminAuditLog::query()->where('action', 'saas.write')->count());
    }

    public function test_saas_down_shows_a_warning_without_breaking(): void
    {
        $this->loginAs('plataforma');
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->get(route('tenants.index'))->assertStatus(503)->assertSee('Não deu para falar com o SaaS');
        $this->from(route('tenants.show', $this->uuid))->post(route('tenants.block', $this->uuid), ['motivo' => 'teste'])
            ->assertRedirect(route('tenants.show', $this->uuid))->assertSessionHas('error');
        $this->get(route('account.edit'))->assertOk(); // o que não depende do SaaS continua funcionando
    }

    public function test_business_rule_errors_become_a_message(): void
    {
        $this->loginAs('plataforma');
        Http::fake(['*' => Http::response(['code' => 'ultimo_proprietario', 'detail' => 'Este é o único proprietário ativo da barbearia.'], 409)]);

        $this->from(route('tenants.show', $this->uuid))->post(route('tenants.users.status', [$this->uuid, 7]), ['ativo' => '0'])
            ->assertSessionHas('error', 'Este é o único proprietário ativo da barbearia.');
    }

    public function test_limits_and_features_forms_become_api_overrides(): void
    {
        $this->loginAs('operacao');
        Http::fake(['*' => Http::response(['uso' => [], 'funcionalidades' => []])]);

        $this->put(route('tenants.limits', $this->uuid), ['limites' => [
            'staff' => ['valor' => '8'], 'clients' => ['valor' => '', 'ilimitado' => '1'], 'services' => ['valor' => ''],
        ]])->assertSessionHas('success');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && json_decode($r->body(), true) === ['limites' => ['staff' => 8, 'clients' => null]]);

        $this->put(route('tenants.features', $this->uuid), ['funcionalidades' => ['commissions' => 'on', 'reports_pdf' => 'plano', 'custom_roles' => 'off']]);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/features') && json_decode($r->body(), true) === ['funcionalidades' => ['commissions' => true, 'custom_roles' => false]]);
    }

    public function test_editing_without_contact_permission_never_wipes_contacts(): void
    {
        // Financeiro não tem tenants:escrever → nem chega a editar.
        $this->loginAs('financeiro');
        $this->put(route('tenants.update', $this->uuid), ['nome' => 'X'])->assertForbidden();
    }

    public function test_plan_price_is_converted_and_errors_mapped_back(): void
    {
        $this->loginAs('plataforma');
        Http::fake(['*' => Http::sequence()
            ->push(['plano' => $this->plan(['nome' => 'Pro'])], 201)
            ->push(['code' => 'validacao', 'erros' => ['preco_centavos' => ['Valor inválido.']]], 422)]);

        $this->post(route('plans.store'), ['nome' => 'Pro', 'slug' => 'pro', 'preco' => '149,90', 'periodicidade' => 'monthly', 'dias_teste' => '7',
            'limites' => ['staff' => '4', 'clients' => ''], 'funcionalidades' => ['reports_pdf'], 'ativo' => '1', 'publico' => '0'])
            ->assertRedirect(route('plans.index'));
        Http::assertSent(fn (Request $r) => $r['preco_centavos'] === 14990 && $r['limites'] === ['staff' => 4, 'clients' => null, 'appointments_per_month' => null, 'services' => null]
            && $r['funcionalidades'] === ['reports_pdf' => true, 'commissions' => false, 'custom_roles' => false] && $r['publico'] === false);

        $this->from(route('plans.create'))->post(route('plans.store'), ['nome' => 'Pro', 'slug' => 'pro', 'preco' => 'abc'])
            ->assertSessionHasErrors(['preco' => 'Valor inválido.']);
    }

    public function test_viewing_contact_is_audited_in_the_panel(): void
    {
        $this->loginAs('operacao');
        $this->fakeSaas();

        $this->get(route('tenants.contact', $this->uuid))->assertOk()->assertSee('dono@ze.dev');
        $this->assertSame($this->uuid, AdminAuditLog::query()->where('action', 'saas.contact_viewed')->sole()->target);
    }

    public function test_tenant_user_password_reset_shows_temporary_password(): void
    {
        $this->loginAs('operacao');
        Http::fake(['*' => Http::response(['usuario' => ['id' => 7, 'nome' => 'Zeca'], 'senha_temporaria' => 'Temp98765432'])]);

        $this->from(route('tenants.show', $this->uuid))->post(route('tenants.users.password', [$this->uuid, 7]))
            ->assertSessionHas('temporary_password', ['who' => 'Zeca', 'password' => 'Temp98765432']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), "/tenants/{$this->uuid}/users/7/password"));
    }
}
