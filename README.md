# Веб-сервис резервирования билетов (Серезбил)

Сервис предназначен для VR-центров, чтобы организовать удобную запись на сеансы игры.

## Запуск

Из корневой папки проекта:

```cmd
docker compose -p tickets up -d
```
<!-- docker compose -p tickets up -d --build -->

Открывать: [http://localhost:8080](http://localhost:8080)

Можно запустить с pgAdmin: `docker compose -p tickets --profile dev up -d`

pgAdmin: [http://localhost:5050](http://localhost:5050) (оно не сразу открывается, нужно немного подождать)
* логин: `admin@example.com`
* пароль: `admin`

Остановить:

```cmd
docker compose -p tickets down
```

Если нужно удалить объёмы: `docker compose -p tickets down -v`

Можно создать `.env` чтобы поменять что-нибудь:
```
APP_PORT=8080
DB_NAME=db
DB_USER=usr
DB_PASSWORD=4aS7KzJ7
PGADMIN_EMAIL=admin@example.com
PGADMIN_PASSWORD=admin
PGADMIN_PORT=5050
```

## Возможности

* Запускается!

## Архитектура

Серверная часть построена на MVC с единой точкой входа (Front Controller).

```text
src/
├── index.php              # Приём запроса, выбор контроллера, обработка ошибок
├── core/                  # Маршрутизация, атрибуты, валидация, сессии, PDO
├── controller/
│   ├── ApiController.php  # Обработка HTTP-запросов к API, JSON-ответ
│   ├── PageController.php # Выбор страницы и подготовка данных
│   └── api/               # Предметные контроллеры (ApiAuth, ApiGames, ...)
├── model/                 # Работа с БД и бизнес-правилами (User, ...)
├── view/                  # View, layout и HTML-шаблоны
└── db/                    # SQL-миграции и начальные данные
```

Запросы к `/api` обрабатывает `ApiController`: `Router` сопоставляет путь и HTTP-метод с атрибутом `Route`, контроллер проверяет доступ и входные данные (`DataContract`), затем вызывает предметный контроллер. Предметные контроллеры наследуют `ApiBase` и обращаются к моделям для работы с данными. Модели не зависят от HTTP и HTML. `PageController` выбирает представление, получает данные и передаёт их в `View`.

Список API-маршрутов определяется в `Router::apiRoutes()`. Он используется и сервером, и генератором TypeScript. Новый предметный контроллер размещается в `src/controller/api/`, наследует `ApiBase` и регистрируется в этом списке. Имена классов начинаются с `Api` (например, `ApiAuth`), чтобы генератор сохранял соответствующие группы методов (`auth`).

## Разработка

### Генерация API-клиента

После изменения маршрутов или контрактов нужно обновить `frontend/src/api.generated.ts`, который автоматически создаётся командой:

```cmd
php scripts/generate-api.php
```

Достаточно PHP CLI 8.4, база данных не нужна. Или можно без установки php локально через докер запустить:

```cmd
docker run --rm -v "%cd%:/project" -w /project php:8.4-cli-alpine php scripts/generate-api.php
```

```sh
docker run --rm -v "${PWD}:/project" -w /project php:8.4-cli-alpine php scripts/generate-api.php
```

Запускать вручную нужно только чтобы работал IntelliSense, при сборке контейнера всё сгенерируется само.
