-- Schemat bazy danych DoGrywka (PostgreSQL 16)

CREATE TABLE IF NOT EXISTS users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nickname VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'player',
    rank_title VARCHAR(60) NOT NULL DEFAULT 'Nowy na Orliku',
    level INTEGER NOT NULL DEFAULT 1,
    xp INTEGER NOT NULL DEFAULT 0,
    sector VARCHAR(60) NOT NULL DEFAULT 'Rejon 04',
    district VARCHAR(80) NOT NULL DEFAULT 'Kraków, Krowodrza / Błonia',
    search_radius SMALLINT NOT NULL DEFAULT 3,
    profile_visibility VARCHAR(20) NOT NULL DEFAULT 'public',
    blik_number VARCHAR(20) NULL,
    notify_assistant BOOLEAN NOT NULL DEFAULT TRUE,
    notify_match_alarm BOOLEAN NOT NULL DEFAULT TRUE,
    notify_blik_pings BOOLEAN NOT NULL DEFAULT TRUE,
    bio TEXT NULL,
    avatar_path VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_role_check CHECK (role IN ('player', 'organizer', 'moderator')),
    CONSTRAINT users_level_check CHECK (level >= 1),
    CONSTRAINT users_xp_check CHECK (xp >= 0),
    CONSTRAINT users_search_radius_check CHECK (search_radius BETWEEN 1 AND 10),
    CONSTRAINT users_visibility_check CHECK (profile_visibility IN ('public', 'squad'))
);

CREATE INDEX IF NOT EXISTS users_role_idx ON users (role);

CREATE TABLE IF NOT EXISTS pitches (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    short_label VARCHAR(40) NOT NULL,
    sport_key VARCHAR(30) NOT NULL,
    address VARCHAR(160) NOT NULL,
    facility_note VARCHAR(200) NULL,
    lat DOUBLE PRECISION NOT NULL,
    lng DOUBLE PRECISION NOT NULL,
    is_free BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pitches_sport_key_check CHECK (
        sport_key IN ('football', 'basketball', 'volleyball', 'boardgames', 'pingpong', 'running')
    ),
    CONSTRAINT pitches_lat_check CHECK (lat BETWEEN -90 AND 90),
    CONSTRAINT pitches_lng_check CHECK (lng BETWEEN -180 AND 180)
);

CREATE INDEX IF NOT EXISTS pitches_sport_key_idx ON pitches (sport_key);
