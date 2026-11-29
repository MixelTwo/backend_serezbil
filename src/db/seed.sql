-- Пароли: Admin12345! и User12345!.
INSERT INTO users (login, email, password_hash, role) VALUES
    ('admin', 'admin@q.we', '$2y$12$IKG9j5qlgDDxpP6iFUv4Ke7sMUMFhYoLImV/UU1FeXKI7P6LBg4LK', 'admin'),
    ('user', 'user@q.we', '$2y$12$7Ww5Wvb3v251R6HCdoJgm.m/nXuIuwrce7XMrO0CMYGkhAi9bsdfC', 'user')
ON CONFLICT DO NOTHING;

INSERT INTO games (title, description, booking_mode, duration_minutes, min_players, max_players, default_price_minor, image_filename) VALUES
    ('Орбитальная смена', 'Восстановите связь на станции вместе с другими участниками.', 'open', 60, 1, 8, 120000, 'orbital-shift.jpg'),
    ('Сигнал со станции', 'Исследуйте заброшенную станцию своей компанией.', 'private', 60, 2, 6, 650000, 'station-signal.jpg'),
    ('Арена векторов', 'Командная игра на виртуальной арене.', 'open', 60, 1, 8, 140000, 'vector-arena.jpg'),
    ('Экспедиция', 'Пройдите маршрут по незнакомой планете.', 'private', 60, 2, 6, 700000, 'expedition.jpg')
ON CONFLICT DO NOTHING;

INSERT INTO zones (name, capacity) VALUES ('Зал «Орбита»', 8), ('Зал «Вектор»', 8)
ON CONFLICT DO NOTHING;

WITH
    plan (title, zone, day_offset, hour) AS (
        VALUES
            ('Орбитальная смена', 'Зал «Орбита»', 1, 11),
            ('Арена векторов', 'Зал «Орбита»', 1, 13),
            ('Орбитальная смена', 'Зал «Орбита»', 1, 15),
            ('Арена векторов', 'Зал «Орбита»', 1, 17),
            ('Сигнал со станции', 'Зал «Вектор»', 1, 12),
            ('Экспедиция', 'Зал «Вектор»', 1, 14),
            ('Сигнал со станции', 'Зал «Вектор»', 1, 16),
            ('Экспедиция', 'Зал «Вектор»', 1, 18),

            ('Орбитальная смена', 'Зал «Орбита»', 2, 11),
            ('Арена векторов', 'Зал «Орбита»', 2, 13),
            ('Орбитальная смена', 'Зал «Орбита»', 2, 15),
            ('Арена векторов', 'Зал «Орбита»', 2, 17),
            ('Сигнал со станции', 'Зал «Вектор»', 2, 12),
            ('Экспедиция', 'Зал «Вектор»', 2, 14),
            ('Сигнал со станции', 'Зал «Вектор»', 2, 16),
            ('Экспедиция', 'Зал «Вектор»', 2, 18),

            ('Орбитальная смена', 'Зал «Орбита»', 3, 11),
            ('Арена векторов', 'Зал «Орбита»', 3, 13),
            ('Орбитальная смена', 'Зал «Орбита»', 3, 15),
            ('Арена векторов', 'Зал «Орбита»', 3, 17),
            ('Сигнал со станции', 'Зал «Вектор»', 3, 12),
            ('Экспедиция', 'Зал «Вектор»', 3, 14),
            ('Сигнал со станции', 'Зал «Вектор»', 3, 16),
            ('Экспедиция', 'Зал «Вектор»', 3, 18),

            ('Орбитальная смена', 'Зал «Орбита»', 4, 11),
            ('Арена векторов', 'Зал «Орбита»', 4, 13),
            ('Орбитальная смена', 'Зал «Орбита»', 4, 15),
            ('Арена векторов', 'Зал «Орбита»', 4, 17),
            ('Сигнал со станции', 'Зал «Вектор»', 4, 12),
            ('Экспедиция', 'Зал «Вектор»', 4, 14),
            ('Сигнал со станции', 'Зал «Вектор»', 4, 16),
            ('Экспедиция', 'Зал «Вектор»', 4, 18),

            ('Орбитальная смена', 'Зал «Орбита»', 5, 11),
            ('Арена векторов', 'Зал «Орбита»', 5, 13),
            ('Орбитальная смена', 'Зал «Орбита»', 5, 15),
            ('Арена векторов', 'Зал «Орбита»', 5, 17),
            ('Сигнал со станции', 'Зал «Вектор»', 5, 12),
            ('Экспедиция', 'Зал «Вектор»', 5, 14),
            ('Сигнал со станции', 'Зал «Вектор»', 5, 16),
            ('Экспедиция', 'Зал «Вектор»', 5, 18)
    ),
    planned AS (
        SELECT g.id AS game_id, z.id AS zone_id,
            (date_trunc('day', now() AT TIME ZONE 'Europe/Moscow') + p.day_offset * interval '1 day' + p.hour * interval '1 hour')
                AT TIME ZONE 'Europe/Moscow' AS starts_at,
            g.duration_minutes, g.booking_mode, g.min_players, g.max_players, g.default_price_minor
        FROM plan p
        JOIN games g ON g.title = p.title
        JOIN zones z ON z.name = p.zone
        WHERE g.is_active AND z.is_active AND g.max_players <= z.capacity
    )
INSERT INTO sessions (game_id, zone_id, starts_at, ends_at, booking_mode, min_players, capacity, price_minor)
SELECT game_id, zone_id, starts_at, starts_at + duration_minutes * interval '1 minute',
    booking_mode, min_players, max_players, default_price_minor
FROM planned
ON CONFLICT DO NOTHING;
