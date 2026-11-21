# Веб-сервис резервирования билетов (Серезбил)

Сервис предназначен для VR-центров, чтобы организовать удобную запись на сеансы игры.

## Запуск

Из корневой папки проекта:

```cmd
docker compose -p tickets up -d
```
<!-- docker compose -p tickets up -d --build -->

Открывать: [http://localhost:8080](http://localhost:8080)

Остановить:

```cmd
docker compose -p tickets down
```

Можно создать `.env` чтобы поменять что-нибудь:
```
APP_PORT=8080
DB_NAME=db
DB_USER=usr
DB_PASSWORD=123
```

## Возможности

* Запускается!
