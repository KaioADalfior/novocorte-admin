<?php

/*
| Ligação com o SaaS. O painel só conversa com o SaaS pela API administrativa
| assinada (HMAC); nunca pelo banco. As credenciais vêm de
|   php artisan api:emitir <nivel>   (rodado na pasta do SaaS)
| e ficam só aqui, no .env do painel.
*/

return [

    'saas_url' => rtrim((string) env('NC_SAAS_URL', 'http://127.0.0.1:8003'), '/'),
    'api_prefix' => '/api/admin/v1',
    'timeout' => (int) env('NC_SAAS_TIMEOUT', 10),

    'credentials' => [
        'leitura' => ['token' => env('NC_API_LEITURA_TOKEN'), 'secret' => env('NC_API_LEITURA_SECRET')],
        'operacao' => ['token' => env('NC_API_OPERACAO_TOKEN'), 'secret' => env('NC_API_OPERACAO_SECRET')],
        'financeiro' => ['token' => env('NC_API_FINANCEIRO_TOKEN'), 'secret' => env('NC_API_FINANCEIRO_SECRET')],
        'plataforma' => ['token' => env('NC_API_PLATAFORMA_TOKEN'), 'secret' => env('NC_API_PLATAFORMA_SECRET')],
    ],

    /*
    | Perfis dos administradores. Cada perfil usa a credencial de mesmo nome,
    | então um administrador só de leitura nunca dispara uma credencial que
    | altera dados. As permissões espelham as da credencial no SaaS.
    */
    'roles' => [
        'leitura' => ['label' => 'Suporte (leitura)', 'abilities' => ['tenants:ler', 'planos:ler', 'cobranca:ler', 'metricas:ler', 'auditoria:ler', 'seguranca:ler', 'config:ler']],
        'operacao' => ['label' => 'Operação', 'abilities' => ['@leitura', 'tenants:escrever', 'tenants:status', 'tenants:contato', 'seguranca:escrever']],
        'financeiro' => ['label' => 'Financeiro', 'abilities' => ['@leitura', 'cobranca:escrever']],
        'plataforma' => ['label' => 'Dono da plataforma', 'abilities' => ['*']],
    ],

    'abilities' => [
        'tenants:ler', 'tenants:escrever', 'tenants:status', 'tenants:contato',
        'planos:ler', 'planos:escrever', 'cobranca:ler', 'cobranca:escrever',
        'metricas:ler', 'auditoria:ler', 'seguranca:ler', 'seguranca:escrever',
        'versoes:escrever', 'config:ler', 'config:escrever',
    ],

    'security' => [
        'login_max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
        'login_decay_seconds' => (int) env('LOGIN_DECAY_SECONDS', 900),
        // Depois da senha, o código do autenticador (ou a configuração dele) precisa vir em até 10 min.
        'two_factor_challenge_seconds' => 600,
        // Sem atividade por este tempo, o painel pede login de novo.
        'idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 30),
    ],
];
