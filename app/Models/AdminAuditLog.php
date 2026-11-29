<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Registro imutável da auditoria do painel. */
class AdminAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'admin_name', 'action', 'target', 'metadata', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public const LABELS = [
        'login.success' => 'Entrou no painel',
        'login.failed' => 'Senha errada no login',
        'login.locked' => 'Login bloqueado por excesso de tentativas',
        'login.two_factor_failed' => 'Código do autenticador errado',
        'login.recovery_code_used' => 'Entrou com código de recuperação',
        'logout' => 'Saiu do painel',
        'two_factor.enabled' => 'Ativou o autenticador (2FA)',
        'two_factor.recovery_regenerated' => 'Gerou novos códigos de recuperação',
        'password.changed' => 'Trocou a própria senha',
        'admin.created' => 'Criou administrador',
        'admin.updated' => 'Alterou administrador',
        'admin.password_reset' => 'Redefiniu a senha de administrador',
        'admin.two_factor_reset' => 'Zerou o autenticador de administrador',
        'saas.write' => 'Alteração no SaaS',
        'saas.contact_viewed' => 'Consultou contato de barbearia',
    ];

    public function actionLabel(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }
}
