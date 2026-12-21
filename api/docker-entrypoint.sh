#!/usr/bin/env sh
set -eu

cd /var/www/html

if [ "${APP_ENV:-local}" != "production" ] && [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
fi

if [ -f artisan ]; then
  php artisan package:discover --ansi >/dev/null 2>&1 || true
fi

exec "$@"
