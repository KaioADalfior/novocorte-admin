#!/bin/sh
# Sobe o container do painel administrativo do Novo Corte.
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERRO: APP_KEY vazia. Configure as variáveis de ambiente no Easypanel." >&2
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
