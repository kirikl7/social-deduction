#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
command -v docker >/dev/null || { echo 'Установите и запустите Docker.'; exit 1; }
if [ ! -f .env ]; then
  umask 077
  app_key_value="$(openssl rand -base64 32)"
  db_password_value="$(openssl rand -hex 32)"
  printf 'APP_KEY=base64:%s\nDB_PASSWORD=%s\nAPP_PORT=8080\nMAIL_UI_PORT=8025\n' "$app_key_value" "$db_password_value" > .env
fi
docker compose up -d --build
docker compose exec -T --user www-data backend php artisan migrate --seed --force
printf '%s\n' 'Приложение готово: http://localhost:8080 (или APP_PORT из .env)' 'Письма восстановления: http://localhost:8025' 'Создать администратора: docker compose exec backend php artisan app:create-admin'
