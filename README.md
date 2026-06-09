# AnyNotify — сервис уведомлений

Небольшой сервис уведомлений: REST API для отправки сообщений пользователям
через разные каналы (email, telegram), с гарантией доставки и отчётностью.

## Стек

- **PHP 8.3+ / Laravel 12**
- **PostgreSQL** — хранилище
- **Очередь на БД** — доставка и повторные попытки
- **Docker / Laravel Sail** — окружение целиком
- **PHPUnit** — тесты, **PHPStan (larastan, level 6)** — статанализ, **Pint** — code style

---

## Запуск

Окружение поднимается через [Laravel Sail](https://laravel.com/docs/sail)
(Docker Compose: приложение, PostgreSQL и воркер очереди).

### 1. Подготовить `.env`

```bash
cp .env.example .env
```

### 2. Установить зависимости

Если на хосте есть PHP и Composer:

```bash
composer install
```

Если их нет — поставить зависимости одноразовым контейнером (как в доке Laravel):

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php85-composer:latest \
    composer install --ignore-platform-reqs
```

### 3. Поднять контейнеры

```bash
./vendor/bin/sail up -d
```

### 4. Сгенерировать ключ и накатить миграции

```bash
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

API доступно на `http://localhost:8080` (порт задаётся `APP_PORT`).

> Воркер очереди (`queue`) запускается отдельным сервисом автоматически —
> уведомления доставляются и повторяются без ручного запуска.

---

## API

Все ответы — JSON. Валидация входящих данных — через `FormRequest`.

### Создать уведомление

```http
POST /api/notifications
```

| Поле       | Правила                                   |
| ---------- | ----------------------------------------- |
| `user_id`  | required, существующий пользователь       |
| `channel`  | required, `email` \| `telegram`           |
| `message`  | required, строка, не более 500 символов   |

```bash
curl -X POST http://localhost:8080/api/notifications \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"user_id":1,"channel":"email","message":"Привет"}'
```

Ответ `201`: уведомление в статусе `processing` (доставка ушла в очередь).

### Статус уведомления

```http
GET /api/notifications/{id}
```

Статусы: `processing` (в обработке) → `sent` (отправлено) / `error` (ошибка).

### История уведомлений пользователя

```http
GET /api/users/{user}/notifications?status=error&channel=email
```

Фильтры `status` и `channel` — необязательные. Ответ постранично (по 15).

### Отчёты (доп. задание)

```http
POST   /api/users/{user}/reports     # запросить генерацию за период
GET    /api/reports/{id}             # статус: pending|processing|ready|failed
GET    /api/reports/{id}/download    # скачать готовый файл (иначе 409)
```

```bash
curl -X POST http://localhost:8080/api/users/1/reports \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"period_from":"2026-05-01","period_to":"2026-06-01"}'
```

Отчёт — JSON-файл во внутренней файловой системе: количество уведомлений
и количество ошибок по каждому каналу за период.

---

## Тесты, статанализ, code style

```bash
./vendor/bin/sail composer test      # PHPUnit
./vendor/bin/sail composer analyse   # PHPStan (level 6)
./vendor/bin/sail composer lint      # Pint (проверка)
./vendor/bin/sail composer fix       # Pint (автоформат)
./vendor/bin/sail composer check     # всё сразу
```

Тесты гоняются на in-memory SQLite (см. `phpunit.xml`) — быстро и изолированно.

---

## Архитектурные решения

### Каналы доставки — open/closed

Канал — это реализация интерфейса
[`App\Channels\Contracts\Channel`](app/Channels/Contracts/Channel.php)
(метод `key()` — какой канал, `send()` — доставка). Реализации перечислены
в [`config/notifications.php`](config/notifications.php); провайдер
[`NotificationServiceProvider`](app/Providers/NotificationServiceProvider.php)
помечает их тегом и собирает в
[`ChannelManager`](app/Channels/ChannelManager.php), который отдаёт нужный
канал по значению enum.

**Добавить новый канал = создать класс + одна строка в конфиге.** Существующий
код (менеджер, job, контроллеры) при этом не меняется.

Реальная отправка не реализована — каналы пишут в лог (заглушки). Чтобы
продемонстрировать повторные попытки, заглушка может имитировать сбой с
вероятностью `CHANNEL_*_FAILURE_RATE`.

### Гарантия доставки — очередь + повторные попытки

Создание уведомления и его доставка разделены:
[`NotificationService`](app/Services/NotificationService.php) сохраняет запись
в статусе `processing` и кладёт
[`SendNotificationJob`](app/Jobs/SendNotificationJob.php) в очередь.

- Очередь на **БД** (`QUEUE_CONNECTION=database`) — задача переживает
  перезапуск воркера, ничего не теряется.
- Канал при сбое **бросает исключение** — для очереди это сигнал повторить
  попытку. Число попыток (`tries`) и задержка (`backoff`) берутся из конфига.
- После исчерпания попыток срабатывает `failed()` — уведомление переходит в
  `error` с текстом причины в `last_error`. Счётчик `attempts` фиксирует число
  попыток.
- `WithoutOverlapping` исключает параллельную обработку одного уведомления.

### Отчёты — устойчивость к падению

[`GenerateReportJob`](app/Jobs/GenerateReportJob.php) считает агрегаты
([`ReportBuilder`](app/Reports/ReportBuilder.php)) и пишет файл **атомарно**:
сначала во временный файл, затем переименовывает в финальный. Статус `ready`
и путь к файлу выставляются только после успешной записи. Если задача упадёт
на середине — `failed()` переведёт отчёт в `failed`, удалит недописанный
временный файл, и «полуготового» отчёта пользователь не увидит.

### Прочее

- **Enum-ы** для статусов и каналов ([`app/Enums`](app/Enums)) — типобезопасность
  вместо «магических строк», и проверка допустимых значений в валидации.
- **Сервисный слой** — бизнес-логика вне контроллеров (тонкие контроллеры).
- **API Resources** — стабильный контракт ответа, развязанный от схемы БД.
- **Индексы** на `(user_id, status)` и `(user_id, channel)` — под фильтры истории.

---

## Что улучшил бы в продакшене

- **Аутентификация и авторизация** API (Sanctum/JWT), rate limiting,
  идемпотентность создания (ключ `Idempotency-Key`), чтобы ретраи клиента не
  плодили дубликаты.
- **Реальные провайдеры** каналов (SMTP/SES, Telegram Bot API) с тайм-аутами,
  circuit breaker и разделением ошибок на временные (ретрай) и постоянные
  (сразу в `error`, без лишних попыток).
- **Dead-letter / алертинг** по `failed_jobs`, метрики доставки, трейсинг.
- **Redis** для очереди вместо БД — выше пропускная способность; отдельные
  очереди/приоритеты по каналам.
- **Шаблоны и локализация** сообщений, хранение адресов канала (email/chat_id)
  отдельно от `user_id`.
- **Отчёты**: выгрузка в объектное хранилище (S3) с подписанными ссылками,
  стриминг больших выборок, форматы CSV/XLSX, чанковая агрегация.
- **CI** (GitHub Actions): прогон Pint + PHPStan + тестов на каждый PR.
- **Хранение истории**: архивация/партиционирование таблицы уведомлений по дате.
