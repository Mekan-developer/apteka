#!/bin/sh
# Прод-entrypoint для php, queue и разовых команд.
# Переменные приходят из .env.production через env_file: файла .env в
# контейнере нет, Laravel читает окружение.
set -e

cd /var/www/app

if [ -z "${APP_KEY:-}" ]; then
    echo "FATAL: APP_KEY не задан в .env.production (см. README, «Продакшен»)" >&2
    exit 1
fi

# Каталоги storage/app и storage/logs приезжают из образа в момент создания
# тома, но том переживает пересборку и о новых подпапках не узнаёт.
mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
         storage/framework/sessions storage/framework/views \
         storage/logs bootstrap/cache

# Манифест пакетов не собирается в образе (composer --no-scripts):
# package:discover поднимает приложение, а ему нужно окружение.
php artisan package:discover --ansi >/dev/null

# Схему догоняет только php (RUN_MIGRATIONS=true в docker-compose.prod.yml):
# параллельный migrate из нескольких контейнеров ловил бы блокировки.
# После рестарта под нагрузкой база может отвечать не сразу, отсюда повторы.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    attempt=1
    until php artisan migrate --force --no-interaction; do
        if [ "$attempt" -ge 10 ]; then
            echo "FATAL: миграции не прошли после 10 попыток" >&2
            exit 1
        fi
        echo "[entrypoint] база не отвечает, попытка $attempt из 10, повтор через 3 с"
        attempt=$((attempt + 1))
        sleep 3
    done
fi

# Кэши собираются на старте, а не в образе: они зависят от переменных окружения.
php artisan optimize

exec docker-php-entrypoint "$@"
