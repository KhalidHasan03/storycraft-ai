#!/usr/bin/env sh
set -eu

cd /var/www/html

if [ "${APP_ENV:-local}" != "production" ] && [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
fi

if [ "${APP_ENV:-local}" != "production" ] && [ -z "${APP_KEY:-}" ]; then
  key_file=storage/framework/app.key
  mkdir -p "$(dirname "$key_file")"
  if [ ! -s "$key_file" ]; then
    generated_key="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    (set -C; printf '%s' "$generated_key" > "$key_file") 2>/dev/null || true
  fi
  APP_KEY="$(cat "$key_file")"
  export APP_KEY
fi

if [ -f artisan ]; then
  php artisan package:discover --ansi >/dev/null 2>&1 || true
fi

exec "$@"
