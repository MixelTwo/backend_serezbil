CREATE TABLE IF NOT EXISTS users (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    login varchar(100) NOT NULL UNIQUE CHECK (length(trim(login)) > 0),
    email varchar(254) NOT NULL UNIQUE CHECK (email = lower(trim(email))),
    password_hash varchar(255) NOT NULL,
    role varchar(10) NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin'))
);
