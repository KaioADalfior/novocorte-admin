<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Administrador da plataforma (só existe no banco do painel). */
class Admin extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    // Sem "lembrar de mim": toda sessão nova passa pelo 2FA.
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    protected function email(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::set(fn (?string $v) => $v === null ? null : mb_strtolower(trim($v)));
    }

    public static function roles(): array
    {
        return config('novocorte.roles');
    }

    public function roleLabel(): string
    {
        return self::roles()[$this->role]['label'] ?? $this->role;
    }

    /** Permissões do perfil, com "@outro" e "*" expandidos (igual às credenciais do SaaS). */
    public static function abilitiesForRole(string $role): array
    {
        $roles = self::roles();
        if (! isset($roles[$role])) {
            return [];
        }
        $out = [];
        foreach ($roles[$role]['abilities'] as $ability) {
            if ($ability === '*') {
                return config('novocorte.abilities');
            }
            $out = str_starts_with($ability, '@')
                ? [...$out, ...self::abilitiesForRole(substr($ability, 1))]
                : [...$out, $ability];
        }

        return array_values(array_unique($out));
    }

    public function allows(string $ability): bool
    {
        return in_array($ability, self::abilitiesForRole($this->role), true);
    }

    /** Gestão de administradores e auditoria do painel: só o dono da plataforma. */
    public function isOwner(): bool
    {
        return $this->role === 'plataforma';
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** "Ana Souza (#3)": vai no X-NC-Actor de cada chamada e aparece na auditoria do SaaS. */
    public function actorLabel(): string
    {
        return $this->id ? $this->name.' (#'.$this->id.')' : $this->name;
    }
}
