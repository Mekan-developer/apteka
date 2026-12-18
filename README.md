# Apteka: поиск дешёвых лекарств по прайсам аптек

Раз в неделю админ загружает Excel-файл с прайсами. Каждый лист файла — прайс одной аптеки,
название листа — название аптеки. Админ вводит название препарата и видит три аптеки,
где он дешевле всего, отдельно для каждой формы, дозировки и фасовки.

Публичных страниц нет: всё, включая API с ценами, доступно только после входа. `/` ведёт в админку.

Интерфейс на двух языках: русском и туркменском.

## Возможности

**Поиск** (работает одинаково в обоих разделах ниже)
- находит препарат с опечатками («анолгин» → «Анальгин»), без дефиса («ношпа» → «Но-шпа»)
  и набранный латиницей («analgin», туркменские буквы тоже понимает);
- ищет по действующему веществу: «цитрамон» находит «ACTION PLUS (ЦИТРАМОН)»;
- учитывает синонимы из админки: «аспирин» ↔ «ацетилсалициловая кислота»;
- если ничего не нашлось, предлагает похожие названия.

**Админка** (`/login`)
- **Где лекарство дешевле** (`/cheapest-prices`): три самые дешёвые аптеки активного прайса для каждой формы,
  дозировки и фасовки, с телефонами, адресом и условиями скидок; показанные варианты скачиваются в Excel.
- **Аналитика цен** (`/analytics`): позиции препарата с числом аптек на каждую дату прайса; по выбранной
  позиции — мин./средняя/медианная/макс. цена по датам, история каждой аптеки и все предложения с экспортом в CSV.
  Вкладки: массовый поиск цен, рынок, динамика, ассортимент поставщика, справочник, контроль совпадений, аудит.
- **Прайсы**: загрузка `.xlsx`, разбор в очереди с прогрессом, результат по каждому листу.
  Новый прайс попадает в поиск только после активации; прошлый уходит в историю, и к нему можно откатиться.
- **Проверка листа**: если колонки не распознались, админ выбирает строку заголовка и колонки
  названия и цены, лист разбирается заново. Выбор запоминается для аптеки и применяется
  к её следующим прайсам, пока не изменится заголовок листа.
- **Синонимы**: связки названий одного препарата.
- **Аптеки**: отметка «Ключевая». Такие аптеки выделены звёздочкой на всех страницах и идут первыми в списках.
- **История цен**: как менялась минимальная цена препарата за последние недели.
- **Пользователи** (только администраторы): создание, блокировка, удаление. Самостоятельной регистрации нет.

**Роли**
- **Сотрудник** (`employee`): только «Где лекарство дешевле».
- **Начальник** (`chief`): всё, кроме «Пользователей» и правки цен и названий в поиске.
- **Администратор** (`admin`): всё, включая «Пользователей» и правку цен и названий в «Где лекарство дешевле».
- **Суперадминистратор** (`super_admin`): как администратор, но его запись нельзя отключить или удалить.

## Стек

- PHP 8.4, Laravel, Fortify (вход, 2FA, passkeys)
- Inertia + Vue 3 + TypeScript, Tailwind, Wayfinder
- PostgreSQL 16 с `pg_trgm` (нечёткий поиск по триграммам), Redis (кэш, сессии, очереди)
- OpenSpout (чтение больших Excel-файлов с небольшим расходом памяти)
- Pest для тестов, Pint для форматирования

## Запуск для разработки

Всё работает в Docker: `php` (php-fpm), `queue` (воркер очереди), `nginx`, `postgres`, `redis`.

```bash
cp .env.example .env
docker compose up -d --build

docker compose exec php composer install
docker compose exec php php artisan key:generate
docker compose exec php php artisan migrate
docker compose exec php php artisan admins:create-super-admin

npm ci
npm run build
```

Сайт: http://localhost:8080, админка: http://localhost:8080/login.
PostgreSQL с хоста доступен на `127.0.0.1:5433`.

`docker-compose.override.yml` подключается автоматически: код монтируется с хоста,
а `www-data` в контейнере получает ваш UID/GID (`HOST_UID`, `HOST_GID`, по умолчанию 1000),
чтобы писать в `storage/` и `bootstrap/cache`.

### Зеркала пакетов

Если прямого доступа к Packagist, npm и Debian нет, образы собираются через зеркала из `.env`:
`PACKAGIST_MIRROR`, `DEBIAN_MIRROR`, `DEBIAN_SECURITY_MIRROR`, `NPM_REGISTRY`.
Оставьте их пустыми, чтобы качать напрямую.

### Фронтенд

Nginx отдаёт собранные файлы из `public/build`, поэтому после правок во Vue/TS
нужно выполнить `npm run build`, иначе изменений не будет видно.
Для горячей перезагрузки можно запустить `npm run dev`.

## Тесты

Тесты используют отдельную базу `testing`; она создаётся при первом запуске PostgreSQL
(`docker/postgres/init`). Запускать внутри контейнера, потому что хост `postgres` виден только в docker-сети:

```bash
docker compose exec php php artisan test --compact
docker compose exec php php artisan test --compact --filter=SearchController
```

Перед коммитом:

```bash
docker compose exec php php vendor/bin/pint --dirty   # форматирование PHP
npm run types:check                                     # проверка типов TypeScript
```

## Полезные команды

```bash
# Создать суперадмина (спросит недостающее)
php artisan admins:create-super-admin --name="Имя" --email=admin@example.com

# Показать листы прайса и их первые строки
php artisan prices:inspect путь/к/файлу.xlsx --rows=8

# Разобрать прайс без сохранения: какие листы распознались, а какие требуют проверки
php artisan prices:dry-run путь/к/файлу.xlsx --sheet="Название листа"
```

## Продакшен

```
apteka.ltm.studio ──80──▶ nginx сервера (без SSL)  /etc/nginx/sites-available/apteka.conf
                    ▼
                 127.0.0.1:8001 ── nginx в контейнере (public/)
                                     └─▶ php:9000  php-fpm
рядом: queue (импорт прайсов), postgres, redis
```

- Код, `vendor` и собранный фронтенд лежат в образах `apteka-php:prod` и `apteka-nginx:prod`.
- Окружение — `.env.production` на сервере, контейнеры получают его как переменные (`env_file`).
- Данные — в томах `apteka_postgres_data`, `apteka_redis_data`, `apteka_storage_app` (прайсы, файлы),
  `apteka_storage_logs`. Имя проекта закреплено в `docker-compose.yml` (`name: apteka`);
  `COMPOSE_PROJECT_NAME` не задавать, иначе compose создаст новые пустые тома.
- Миграции применяет контейнер `php` при каждом старте, кэш конфига и маршрутов собирается там же.
- Всё ставится через зеркала Nexus (packagist, npm, Debian; ссылки на GitHub в `composer.lock`
  переписываются при сборке). Базовые образы — через `registry-mirrors` в `/etc/docker/daemon.json`.

Все команды — через алиас, из каталога проекта на сервере:

```bash
echo "alias dc='docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.prod.yml'" >> ~/.bashrc
source ~/.bashrc
```

### Первая установка

```bash
git clone <repo-url> /srv/apteka && cd /srv/apteka
cp .env.production.example .env.production
nano .env.production            # DB_PASSWORD, REDIS_PASSWORD (openssl rand -base64 24)
dc build
dc run --rm artisan key:generate --show    # результат — в APP_KEY в .env.production
dc up -d
dc logs -f php                  # миграции, затем "ready to handle connections"
dc exec php php artisan admins:create-super-admin
```

nginx сервера: готовый конфиг `docker/nginx/host/apteka.conf` копируется в
`/etc/nginx/sites-available/apteka.conf` (команды — в шапке файла). Сайт открыт по http,
поэтому в `.env.production` `SESSION_SECURE_COOKIE=false`.

### Обновление

```bash
git pull
dc build
dc up -d
dc logs -f php
docker image prune -f
```

Поменялся только `.env.production` — пересборка не нужна, хватит `dc up -d`.
После обновления, которое меняет разбор названий (форма выпуска, контакты аптек), один раз:
`dc exec php php artisan prices:refresh`.

### Эксплуатация

```bash
dc ps
dc logs -f php queue
dc exec php tail -f storage/logs/laravel-$(date +%F).log
dc exec php php artisan queue:failed
dc run --rm artisan migrate:status
```

Бэкап базы и загруженных прайсов:

```bash
dc exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > /srv/backups/db-$(date +%F).sql.gz
docker run --rm -v apteka_storage_app:/data:ro -v /srv/backups:/backup alpine \
  tar czf /backup/storage-$(date +%F).tar.gz -C /data .
```

## Устройство кода

```
Request → Route → Controller → Action / Service → Repository → Resource
                      ↑
                FormRequest
```

- `app/Services/Prices/Parsing/`: разбор листа (поиск заголовка, цены, скидки, нормализация названий);
- `app/Services/Prices/PriceImportService.php`: импорт файла и повторный разбор листа;
- `app/Services/Prices/PriceSearchService.php` и `app/Repositories/PriceItemRepository.php`: поиск;
- `app/Jobs/`: импорт и повторный разбор идут в очереди;
- `config/prices.php`: пороги поиска, лимит размера файла, глубина истории.

Подробное описание правил разбора прайсов и поиска: [docs/price-search.md](docs/price-search.md).
Правила разработки (архитектура, локализация, уведомления, тесты): [CLAUDE.md](CLAUDE.md).
