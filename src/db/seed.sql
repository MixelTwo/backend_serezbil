-- Пароли: Admin12345! и User12345!.
INSERT INTO users (login, email, password_hash, role) VALUES
    ('admin', 'admin@q.we', '$2y$12$IKG9j5qlgDDxpP6iFUv4Ke7sMUMFhYoLImV/UU1FeXKI7P6LBg4LK', 'admin'),
    ('user', 'user@q.we', '$2y$12$7Ww5Wvb3v251R6HCdoJgm.m/nXuIuwrce7XMrO0CMYGkhAi9bsdfC', 'user')
ON CONFLICT DO NOTHING;

INSERT INTO games (title, description, booking_mode, duration_minutes, min_players, max_players, default_price_minor) VALUES
    ('Орбитальная смена', 'Восстановите связь на станции вместе с другими участниками.', 'open', 60, 1, 8, 120000),
    ('Сигнал со станции', 'Исследуйте заброшенную станцию своей компанией.', 'private', 60, 2, 6, 650000),
    ('Арена векторов', 'Командная игра на виртуальной арене.', 'open', 60, 1, 8, 140000),
    ('Экспедиция', 'Пройдите маршрут по незнакомой планете.', 'private', 60, 2, 6, 700000)
ON CONFLICT DO NOTHING;

INSERT INTO zones (name, capacity) VALUES ('Зал «Орбита»', 8), ('Зал «Вектор»', 8)
ON CONFLICT DO NOTHING;

WITH
    slots (title, zone, hours) AS (VALUES
        ('Орбитальная смена', 'Зал «Орбита»', 12),
        ('Сигнал со станции', 'Зал «Вектор»', 12),
        ('Арена векторов', 'Зал «Орбита»', 15),
        ('Экспедиция', 'Зал «Вектор»', 15)
    ),
    planned AS (
        SELECT g.*, z.id AS zone_id,
            date_trunc('day', now()) + interval '1 day' + s.hours * interval '1 hour' AS starts_at
        FROM slots s
        JOIN games g ON g.title = s.title
        JOIN zones z ON z.name = s.zone
        WHERE g.is_active AND z.is_active AND g.max_players <= z.capacity
    )
INSERT INTO sessions (game_id, zone_id, starts_at, ends_at, booking_mode, min_players, capacity, price_minor)
SELECT id, zone_id, starts_at, starts_at + duration_minutes * interval '1 minute',
    booking_mode, min_players, max_players, default_price_minor
FROM planned
ON CONFLICT DO NOTHING;
