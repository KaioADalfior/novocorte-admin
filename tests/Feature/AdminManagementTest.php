<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_platform_owner_manages_admins(): void
    {
        foreach (['leitura', 'operacao', 'financeiro'] as $role) {
            $this->loginAs($role);
            $this->get(route('admins.index'))->assertForbidden();
            $this->get(route('panel-audit.index'))->assertForbidden();
            $this->post(route('admins.store'), ['name' => 'X', 'email' => 'x@x.dev', 'role' => 'plataforma'])->assertForbidden();
        }
        $this->assertSame(0, Admin::query()->where('email', 'x@x.dev')->count());
    }

    public function test_owner_creates_admin_with_temporary_password_and_pending_two_factor(): void
    {
        $this->loginAs('plataforma');

        $this->post(route('admins.store'), ['name' => 'Carla', 'email' => 'CARLA@nc.dev', 'role' => 'financeiro'])
            ->assertRedirect(route('admins.index'))->assertSessionHas('temporary_password');

        $carla = Admin::query()->where('email', 'carla@nc.dev')->sole();
        $this->assertTrue($carla->must_change_password);
        $this->assertFalse($carla->hasTwoFactor());
        $this->assertTrue(Hash::check(session('temporary_password')['password'], $carla->password));
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'admin.created')->count());
    }

    public function test_cannot_lock_out_the_last_owner_or_yourself(): void
    {
        $me = $this->loginAs('plataforma');

        $this->put(route('admins.update', $me), ['name' => $me->name, 'email' => $me->email, 'role' => 'leitura', 'is_active' => '1'])->assertSessionHas('error');
        $this->put(route('admins.update', $me), ['name' => $me->name, 'email' => $me->email, 'role' => 'plataforma', 'is_active' => '0'])->assertSessionHas('error');
        $this->assertSame('plataforma', $me->fresh()->role);
        $this->assertTrue($me->fresh()->is_active);

        $this->post(route('admins.two-factor', $me))->assertSessionHas('error');
        $this->assertTrue($me->fresh()->hasTwoFactor());
    }

    public function test_owner_resets_password_and_authenticator_of_another_admin(): void
    {
        $this->loginAs('plataforma');
        $bia = Admin::factory()->role('operacao')->withTwoFactor()->create();

        $this->post(route('admins.two-factor', $bia))->assertSessionHas('success');
        $this->assertFalse($bia->fresh()->hasTwoFactor());

        $this->post(route('admins.password', $bia))->assertSessionHas('temporary_password');
        $this->assertTrue($bia->fresh()->must_change_password);

        $this->put(route('admins.update', $bia), ['name' => 'Bia', 'email' => $bia->email, 'role' => 'operacao', 'is_active' => '0'])->assertRedirect(route('admins.index'));
        $this->assertFalse($bia->fresh()->is_active);
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('admin:criar', ['--nome' => 'Dono', '--email' => 'dono@nc.dev'])
            ->expectsQuestion('Senha (mín. 10 caracteres, letras e números)', 'senha-forte-123')
            ->expectsQuestion('Repita a senha', 'senha-forte-123')
            ->assertSuccessful();

        $this->assertTrue(Admin::query()->where('email', 'dono@nc.dev')->sole()->isOwner());

        $this->artisan('admin:criar', ['--nome' => 'Fraca', '--email' => 'fraca@nc.dev'])
            ->expectsQuestion('Senha (mín. 10 caracteres, letras e números)', '123')
            ->expectsQuestion('Repita a senha', '123')
            ->assertFailed();
    }
}
