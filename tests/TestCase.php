<?php

namespace Tests;

use App\Models\Admin;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Nenhum teste fala com um SaaS de verdade: as respostas vêm de Http::fake.
        Http::preventStrayRequests();
    }

    /** Administrador logado (já passou pelo 2FA). */
    protected function loginAs(string $role = 'plataforma', array $attributes = []): Admin
    {
        $admin = Admin::factory()->role($role)->withTwoFactor()->create($attributes);
        $this->actingAs($admin)->withSession(['last_activity_at' => time()]);

        return $admin;
    }

    /** URL da API do SaaS falso usada nos testes. */
    protected function api(string $path): string
    {
        return 'http://saas.test/api/admin/v1/'.ltrim($path, '/');
    }
}
