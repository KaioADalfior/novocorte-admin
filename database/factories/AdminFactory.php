<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Security\Totp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Admin> */
class AdminFactory extends Factory
{
    protected $model = Admin::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'senha-forte-123',
            'role' => 'plataforma',
            'is_active' => true,
        ];
    }

    public function role(string $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }

    /** Com autenticador já configurado (segredo conhecido nos testes). */
    public function withTwoFactor(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->afterMaking(function (Admin $admin) use ($secret): void {
            $admin->two_factor_secret = $secret;
            $admin->two_factor_confirmed_at = now();
            $admin->two_factor_recovery_codes = [];
        });
    }
}
