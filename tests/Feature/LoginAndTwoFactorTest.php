<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Security\Totp;
use App\Security\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginAndTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    public function test_password_alone_does_not_log_in(): void
    {
        Admin::factory()->withTwoFactor(self::SECRET)->create(['email' => 'ana@nc.dev']);

        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123'])
            ->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_wrong_password_and_inactive_admin_get_the_same_generic_error(): void
    {
        Admin::factory()->withTwoFactor()->create(['email' => 'ana@nc.dev']);
        Admin::factory()->withTwoFactor()->create(['email' => 'off@nc.dev', 'is_active' => false]);

        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'errada'])->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->post(route('login.store'), ['email' => 'off@nc.dev', 'password' => 'senha-forte-123'])->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->post(route('login.store'), ['email' => 'ninguem@nc.dev', 'password' => 'x'])->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->assertSame(3, AdminAuditLog::query()->where('action', 'login.failed')->count());
    }

    public function test_login_is_rate_limited(): void
    {
        Admin::factory()->withTwoFactor()->create(['email' => 'ana@nc.dev']);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'errada']);
        }

        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_code_from_authenticator_completes_login_and_cannot_be_reused(): void
    {
        $admin = Admin::factory()->withTwoFactor(self::SECRET)->create(['email' => 'ana@nc.dev']);
        $code = Totp::code(self::SECRET, Totp::timestep());

        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123']);
        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);

        // Mesmo código em outro login: recusado (replay).
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123']);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_first_access_forces_authenticator_setup_and_shows_recovery_codes_once(): void
    {
        $admin = Admin::factory()->create(['email' => 'novo@nc.dev']);

        $this->post(route('login.store'), ['email' => 'novo@nc.dev', 'password' => 'senha-forte-123'])->assertRedirect(route('two-factor.setup'));
        $this->get(route('two-factor.challenge'))->assertRedirect(route('two-factor.setup'));
        $this->get(route('two-factor.setup'))->assertOk()->assertSee('otpauth:', false);

        $secret = session('login.setup_secret');
        $this->assertNull($admin->fresh()->two_factor_secret, 'O segredo só é salvo depois de confirmado.');

        $this->post(route('two-factor.confirm'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post(route('two-factor.confirm'), ['code' => Totp::code($secret, Totp::timestep())])
            ->assertRedirect(route('dashboard'))->assertSessionHas('recovery_codes');

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactor());
        $this->assertSame($secret, $admin->two_factor_secret);
        $this->assertCount(8, $admin->two_factor_recovery_codes);
        $this->assertAuthenticatedAs($admin);
        // No banco: segredo criptografado e só o hash dos códigos.
        $raw = \DB::table('admins')->where('id', $admin->id)->first();
        $this->assertStringNotContainsString($secret, $raw->two_factor_secret);
    }

    public function test_recovery_code_works_once(): void
    {
        $admin = Admin::factory()->withTwoFactor(self::SECRET)->create(['email' => 'ana@nc.dev']);
        [$code] = app(TwoFactor::class)->regenerateRecoveryCodes($admin);

        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123']);
        $this->post(route('two-factor.verify'), ['recovery_code' => strtoupper($code)])->assertRedirect(route('dashboard'));
        $this->assertCount(7, $admin->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123']);
        $this->post(route('two-factor.verify'), ['recovery_code' => $code])->assertSessionHasErrors('code');
    }

    public function test_pending_login_expires(): void
    {
        Admin::factory()->withTwoFactor(self::SECRET)->create(['email' => 'ana@nc.dev']);
        $this->post(route('login.store'), ['email' => 'ana@nc.dev', 'password' => 'senha-forte-123']);

        $this->travel(11)->minutes();
        $this->post(route('two-factor.verify'), ['code' => Totp::code(self::SECRET, Totp::timestep())])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivated_admin_or_reset_two_factor_is_logged_out_immediately(): void
    {
        $admin = $this->loginAs('operacao');
        $admin->forceFill(['is_active' => false])->save();
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->assertGuest();

        $other = $this->loginAs('operacao');
        $other->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->get(route('account.edit'))->assertRedirect(route('login'));
    }

    public function test_idle_session_is_closed(): void
    {
        $admin = Admin::factory()->withTwoFactor()->create();
        $this->actingAs($admin)->withSession(['last_activity_at' => time() - 31 * 60]);

        $this->get(route('account.edit'))->assertRedirect(route('login'))->assertSessionHas('warning', 'Sessão encerrada por inatividade.');
    }

    public function test_temporary_password_forces_change_before_anything_else(): void
    {
        $admin = $this->loginAs('plataforma', ['must_change_password' => true]);

        $this->get(route('dashboard'))->assertRedirect(route('account.edit'));
        $this->put(route('account.password'), ['current_password' => 'senha-forte-123', 'password' => 'nova-senha-456', 'password_confirmation' => 'nova-senha-456'])
            ->assertRedirect(route('dashboard'));
        $this->assertFalse($admin->fresh()->must_change_password);
    }
}
