CREATE EXTENSION IF NOT EXISTS btree_gist;

CREATE TABLE games (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title varchar(120) NOT NULL UNIQUE CHECK (length(trim(title)) > 0),
    description text NOT NULL CHECK (length(trim(description)) BETWEEN 1 AND 5000),
    booking_mode varchar(10) NOT NULL CHECK (booking_mode IN ('open', 'private')),
    duration_minutes integer NOT NULL CHECK (duration_minutes BETWEEN 10 AND 240),
    min_players integer NOT NULL DEFAULT 1 CHECK (min_players BETWEEN 1 AND 100),
    max_players integer NOT NULL CHECK (max_players BETWEEN min_players AND 100),
    default_price_minor integer NOT NULL CHECK (default_price_minor BETWEEN 1 AND 10000000),
    is_active boolean NOT NULL DEFAULT true,
    CHECK (booking_mode <> 'open' OR min_players = 1)
);

CREATE TABLE zones (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name varchar(100) NOT NULL UNIQUE CHECK (length(trim(name)) > 0),
    capacity integer NOT NULL CHECK (capacity BETWEEN 1 AND 100),
    is_active boolean NOT NULL DEFAULT true
);

CREATE TABLE sessions (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id integer NOT NULL REFERENCES games(id),
    zone_id integer NOT NULL REFERENCES zones(id),
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL CHECK (ends_at > starts_at),
    booking_mode varchar(10) NOT NULL CHECK (booking_mode IN ('open', 'private')),
    min_players integer NOT NULL CHECK (min_players BETWEEN 1 AND 100),
    capacity integer NOT NULL CHECK (capacity BETWEEN min_players AND 100),
    price_minor integer NOT NULL CHECK (price_minor BETWEEN 1 AND 10000000),
    status varchar(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'cancelled')),
    CHECK (booking_mode <> 'open' OR min_players = 1),
    UNIQUE (id, booking_mode),
    EXCLUDE USING gist (zone_id WITH =, tstzrange(starts_at, ends_at, '[)') WITH &&)
        WHERE (status = 'active')
);
CREATE INDEX sessions_game_start ON sessions(game_id, starts_at);
CREATE INDEX sessions_start ON sessions(starts_at);

CREATE TABLE orders (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id integer NOT NULL REFERENCES users(id),
    session_id integer NOT NULL,
    booking_mode varchar(10) NOT NULL,
    participants integer NOT NULL CHECK (participants BETWEEN 1 AND 100),
    price_minor integer NOT NULL CHECK (price_minor BETWEEN 1 AND 10000000),
    total_minor integer NOT NULL CHECK (total_minor BETWEEN 1 AND 1000000000),
    status varchar(10) NOT NULL DEFAULT 'pending'
        CHECK (status IN ('pending', 'paid', 'cancelled', 'expired', 'refunded')),
    created_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    expires_at timestamptz NOT NULL,
    paid_at timestamptz,
    FOREIGN KEY (session_id, booking_mode) REFERENCES sessions(id, booking_mode),
    CHECK (expires_at > created_at AND expires_at <= created_at + interval '15 minutes'),
    CHECK ((status IN ('paid', 'refunded')) = (paid_at IS NOT NULL)),
    CHECK (paid_at IS NULL OR (paid_at >= created_at AND paid_at < expires_at)),
    CHECK (total_minor = CASE WHEN booking_mode = 'open' THEN price_minor * participants ELSE price_minor END)
);

CREATE UNIQUE INDEX orders_one_private ON orders(session_id)
    WHERE booking_mode = 'private' AND status IN ('pending', 'paid');
CREATE INDEX orders_session_state ON orders(session_id, status, expires_at);
CREATE INDEX orders_user_created ON orders(user_id, created_at DESC);

CREATE TABLE tickets (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id integer NOT NULL REFERENCES orders(id),
    number integer NOT NULL CHECK (number BETWEEN 1 AND 100),
    code uuid NOT NULL UNIQUE DEFAULT gen_random_uuid(),
    status varchar(10) NOT NULL DEFAULT 'valid' CHECK (status IN ('valid', 'used', 'void')),
    issued_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    checked_in_at timestamptz,
    UNIQUE (order_id, number),
    CHECK ((status = 'used') = (checked_in_at IS NOT NULL)),
    CHECK (checked_in_at IS NULL OR checked_in_at >= issued_at)
);
