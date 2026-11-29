<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Rótulos e cores dos dados que vêm da API do SaaS. */
final class Labels
{
    public const TENANT_STATUS = [
        'active' => ['Ativa', 'emerald'],
        'blocked' => ['Bloqueada', 'rose'],
        'suspended' => ['Suspensa', 'amber'],
        'canceled' => ['Cancelada', 'zinc'],
    ];

    public const INVOICE_STATUS = [
        'pending' => ['Em aberto', 'sky'],
        'paid' => ['Paga', 'emerald'],
        'overdue' => ['Vencida', 'rose'],
        'canceled' => ['Cancelada', 'zinc'],
        'refunded' => ['Estornada', 'zinc'],
    ];

    public const SUBSCRIPTION_STATUS = [
        'trialing' => 'Período de teste', 'active' => 'Ativa', 'past_due' => 'Em atraso',
        'suspended' => 'Suspensa', 'canceled' => 'Cancelada',
    ];

    public const USER_STATUS = ['active' => ['Ativo', 'emerald'], 'inactive' => ['Inativo', 'zinc']];

    public static function date(?string $iso, string $format = 'd/m/Y H:i'): string
    {
        if (! $iso) {
            return '—';
        }

        return CarbonImmutable::parse($iso)->setTimezone(config('app.timezone'))->format($format);
    }

    public static function money(?int $cents): string
    {
        return 'R$ '.number_format(((int) $cents) / 100, 2, ',', '.');
    }

    public static function limit(?int $value): string
    {
        return $value === null ? 'ilimitado' : (string) $value;
    }
}
