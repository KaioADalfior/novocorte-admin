#!/bin/sh
# Sobe o container do painel administrativo do Novo Corte.
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERRO: APP_KEY vazia. Configure as variáveis de ambiente no Easypanel." >&2
    exit 1
fi

# Proteções de produção: não sobe com configuração perigosa ou incompleta.
if [ "${APP_ENV:-}" != "production" ]; then
    echo "ERRO: APP_ENV precisa ser production nas variáveis do Easypanel." >&2
    exit 1
fi
case "${APP_DEBUG:-false}" in
    true|1|TRUE|True)
        echo "ERRO: APP_DEBUG=true em produção expõe detalhes internos. Use APP_DEBUG=false." >&2
        exit 1
        ;;
esac
case "${DB_CONNECTION:-}" in
    mysql|mariadb) ;;
    *)
        echo "ERRO: DB_CONNECTION precisa ser mysql (está: '${DB_CONNECTION:-vazio}'). Confira as variáveis do Easypanel." >&2
        exit 1
        ;;
esac
if [ -z "${DB_HOST:-}" ] || [ -z "${DB_PASSWORD:-}" ]; then
    echo "ERRO: DB_HOST e DB_PASSWORD são obrigatórios (DB_HOST é só o Internal Host, sem mysql://)." >&2
    exit 1
fi
case "$DB_HOST" in
    *://*|*@*)
        echo "ERRO: DB_HOST deve ser só o nome do host (ex.: novo_corte_saas-db), não a URL de conexão." >&2
        exit 1
        ;;
esac

case "${NC_SAAS_URL:-}" in
    https://*) ;;
    *)
        echo "ERRO: NC_SAAS_URL precisa ser o endereço HTTPS do SaaS (ex.: https://novocorte.daksolucoes.com.br). Está: '${NC_SAAS_URL:-vazio}'." >&2
        exit 1
        ;;
esac
if [ -z "${NC_API_LEITURA_TOKEN:-}" ] || [ -z "${NC_API_PLATAFORMA_SECRET:-}" ]; then
    echo "ERRO: faltam as credenciais NC_API_* (gere no SaaS com php artisan api:emitir <nivel>)." >&2
    exit 1
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

php artisan package:discover --ansi >/dev/null

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
