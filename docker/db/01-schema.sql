-- Schemat bazy danych DoGrywka (PostgreSQL 16)
-- Znormalizowany do 1NF, 2NF i 3NF (relacje 1:1, 1:N oraz M:N)

CREATE TABLE IF NOT EXISTS users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nickname VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    google_id VARCHAR(128) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'player',
    is_banned BOOLEAN NOT NULL DEFAULT FALSE,
    two_factor_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    level INTEGER NOT NULL DEFAULT 1,
    xp INTEGER NOT NULL DEFAULT 0,
    bio TEXT NULL,
    avatar_path VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_role_check CHECK (role IN ('player', 'moderator')),
    CONSTRAINT users_level_check CHECK (level >= 1),
    CONSTRAINT users_xp_check CHECK (xp >= 0)
);

CREATE INDEX IF NOT EXISTS users_role_idx ON users (role);

-- Relacja 1:1 z tabelą users (preferencje z ekranu /settings)
CREATE TABLE IF NOT EXISTS user_settings (
    user_id BIGINT PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
    city VARCHAR(60) NOT NULL DEFAULT 'Kraków',
    district VARCHAR(80) NOT NULL DEFAULT 'Krowodrza / Błonia',
    sector VARCHAR(40) NOT NULL DEFAULT 'Rejon 04',
    search_radius SMALLINT NOT NULL DEFAULT 3,
    profile_visibility VARCHAR(20) NOT NULL DEFAULT 'public',
    blik_number VARCHAR(20) NULL,
    notify_assistant BOOLEAN NOT NULL DEFAULT TRUE,
    notify_match_alarm BOOLEAN NOT NULL DEFAULT TRUE,
    notify_blik_pings BOOLEAN NOT NULL DEFAULT TRUE,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT user_settings_radius_check CHECK (search_radius BETWEEN 1 AND 10),
    CONSTRAINT user_settings_visibility_check CHECK (profile_visibility IN ('public', 'squad'))
);

CREATE TABLE IF NOT EXISTS pitches (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    short_label VARCHAR(40) NOT NULL,
    sport_key VARCHAR(30) NOT NULL,
    city VARCHAR(60) NOT NULL DEFAULT 'Kraków',
    district VARCHAR(80) NULL,
    street_address VARCHAR(120) NOT NULL,
    surface VARCHAR(60) NULL,
    has_lighting BOOLEAN NOT NULL DEFAULT FALSE,
    notes VARCHAR(200) NULL,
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
CREATE INDEX IF NOT EXISTS pitches_city_district_idx ON pitches (city, district);

-- Relacje 1:N z users (organizer_id) oraz pitches (pitch_id)
CREATE TABLE IF NOT EXISTS games (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    organizer_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    pitch_id BIGINT NOT NULL REFERENCES pitches (id) ON DELETE RESTRICT,
    title VARCHAR(120) NOT NULL,
    sport_key VARCHAR(30) NOT NULL,
    starts_at TIMESTAMPTZ NOT NULL,
    duration_minutes SMALLINT NOT NULL DEFAULT 90,
    players_limit SMALLINT NOT NULL,
    total_cost INTEGER NOT NULL DEFAULT 0,
    visibility VARCHAR(20) NOT NULL DEFAULT 'public',
    join_code_hash VARCHAR(255) NULL,
    description TEXT NULL,
    equipment TEXT NULL,
    reservation_code VARCHAR(80) NULL,
    alert_banner TEXT NULL,
    organizer_note TEXT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT games_sport_key_check CHECK (
        sport_key IN ('football', 'basketball', 'volleyball', 'boardgames', 'pingpong', 'running')
    ),
    CONSTRAINT games_duration_check CHECK (duration_minutes BETWEEN 15 AND 360),
    CONSTRAINT games_players_limit_check CHECK (players_limit BETWEEN 2 AND 40),
    CONSTRAINT games_total_cost_check CHECK (total_cost BETWEEN 0 AND 5000),
    CONSTRAINT games_visibility_check CHECK (visibility IN ('public', 'private'))
);

CREATE INDEX IF NOT EXISTS games_starts_at_idx ON games (starts_at);
CREATE INDEX IF NOT EXISTS games_sport_key_idx ON games (sport_key);
CREATE INDEX IF NOT EXISTS games_organizer_id_idx ON games (organizer_id);
CREATE INDEX IF NOT EXISTS games_pitch_id_idx ON games (pitch_id);
CREATE INDEX IF NOT EXISTS games_visibility_idx ON games (visibility);

-- Relacja M:N między users a games
CREATE TABLE IF NOT EXISTS game_participants (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id BIGINT NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    status VARCHAR(20) NOT NULL DEFAULT 'squad',
    is_paid BOOLEAN NOT NULL DEFAULT FALSE,
    note VARCHAR(120) NULL,
    joined_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reminder_sent_at TIMESTAMPTZ NULL,
    CONSTRAINT game_participants_status_check CHECK (status IN ('squad', 'bench')),
    CONSTRAINT game_participants_unique UNIQUE (game_id, user_id)
);

CREATE INDEX IF NOT EXISTS game_participants_game_status_idx ON game_participants (game_id, status);
CREATE INDEX IF NOT EXISTS game_participants_user_id_idx ON game_participants (user_id);
CREATE INDEX IF NOT EXISTS game_participants_reminder_pending_idx
    ON game_participants (game_id)
    WHERE status = 'squad' AND reminder_sent_at IS NULL;

CREATE TABLE IF NOT EXISTS stickers (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code VARCHAR(16) NOT NULL UNIQUE,
    category VARCHAR(40) NOT NULL,
    tag VARCHAR(40) NOT NULL,
    tone VARCHAR(20) NOT NULL DEFAULT 'neutral',
    icon VARCHAR(16) NOT NULL,
    name VARCHAR(80) NOT NULL,
    short_desc VARCHAR(160) NOT NULL,
    long_desc TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT stickers_tone_check CHECK (
        tone IN ('danger', 'success', 'warning', 'orange', 'gold', 'neutral', 'primary', 'accent')
    )
);

-- Relacja M:N między users a stickers
CREATE TABLE IF NOT EXISTS user_stickers (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    sticker_id BIGINT NOT NULL REFERENCES stickers (id) ON DELETE CASCADE,
    awarded_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT user_stickers_unique UNIQUE (user_id, sticker_id)
);

CREATE INDEX IF NOT EXISTS user_stickers_user_awarded_idx ON user_stickers (user_id, awarded_at DESC);

-- Audyt nieudanych prób logowania oraz źródło danych dla blokady brute-force (bez przechowywania haseł)
CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    login_identifier VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NULL,
    reason VARCHAR(40) NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cleared_at TIMESTAMPTZ NULL,
    CONSTRAINT login_attempts_reason_check CHECK (
        reason IN ('invalid_credentials', 'account_banned', 'rate_limited')
    )
);

CREATE INDEX IF NOT EXISTS login_attempts_ip_attempted_idx
    ON login_attempts (ip_address, attempted_at DESC);
CREATE INDEX IF NOT EXISTS login_attempts_login_attempted_idx
    ON login_attempts (LOWER(login_identifier), attempted_at DESC);

-- Jednorazowe tokeny resetu hasła (zapisywane wyłącznie jako hash SHA-256)
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMPTZ NOT NULL,
    used_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS password_reset_tokens_user_idx
    ON password_reset_tokens (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS password_reset_tokens_expires_idx
    ON password_reset_tokens (expires_at);

-- Jednorazowe 6-cyfrowe kody 2FA wysyłane e-mailem (wyłącznie hash, ważne 10 min, limit prób)
CREATE TABLE IF NOT EXISTS two_factor_codes (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    code_hash VARCHAR(255) NOT NULL,
    attempts SMALLINT NOT NULL DEFAULT 0,
    expires_at TIMESTAMPTZ NOT NULL,
    used_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT two_factor_codes_attempts_check CHECK (attempts >= 0)
);

CREATE INDEX IF NOT EXISTS two_factor_codes_user_idx
    ON two_factor_codes (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS two_factor_codes_expires_idx
    ON two_factor_codes (expires_at);

-- Powiadomienia w aplikacji (dzwonek w nagłówku: zrzutki BLIK, skład, alarmy meczowe, vlepki)
CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    category VARCHAR(30) NOT NULL DEFAULT 'INFO',
    title VARCHAR(140) NOT NULL,
    body VARCHAR(280) NOT NULL,
    link_url VARCHAR(255) NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS notifications_user_unread_idx
    ON notifications (user_id, is_read, created_at DESC);

-- Funkcja wyzwalacza automatycznie aktualizująca updated_at przy każdej modyfikacji rekordu
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_users_set_updated_at ON users;
CREATE TRIGGER trg_users_set_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_user_settings_set_updated_at ON user_settings;
CREATE TRIGGER trg_user_settings_set_updated_at
    BEFORE UPDATE ON user_settings
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_games_set_updated_at ON games;
CREATE TRIGGER trg_games_set_updated_at
    BEFORE UPDATE ON games
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

-- Widok SQL podsumowujący nadchodzące ustawki z liczbą wolnych miejsc i wyliczoną zrzutką na osobę
CREATE OR REPLACE VIEW v_upcoming_games_summary AS
SELECT
    g.id AS game_id,
    g.title,
    g.sport_key,
    g.visibility,
    (g.join_code_hash IS NOT NULL) AS requires_join_code,
    g.starts_at,
    g.duration_minutes,
    g.players_limit,
    g.total_cost,
    CASE
        WHEN g.total_cost > 0 AND g.players_limit > 0
            THEN CEIL(g.total_cost::NUMERIC / g.players_limit)::INTEGER
        ELSE 0
    END AS cost_per_person,
    p.id AS pitch_id,
    p.name AS pitch_name,
    p.district AS pitch_district,
    p.street_address AS pitch_address,
    p.lat,
    p.lng,
    u.id AS organizer_id,
    u.nickname AS organizer_nickname,
    COALESCE(COUNT(gp.id) FILTER (WHERE gp.status = 'squad'), 0)::INTEGER AS squad_count,
    COALESCE(COUNT(gp.id) FILTER (WHERE gp.status = 'bench'), 0)::INTEGER AS bench_count,
    GREATEST(
        0,
        g.players_limit - COALESCE(COUNT(gp.id) FILTER (WHERE gp.status = 'squad'), 0)
    )::INTEGER AS open_slots
FROM games g
INNER JOIN pitches p ON p.id = g.pitch_id
INNER JOIN users u ON u.id = g.organizer_id
LEFT JOIN game_participants gp ON gp.game_id = g.id
WHERE (g.starts_at + (g.duration_minutes * INTERVAL '1 minute')) >= CURRENT_TIMESTAMP
GROUP BY g.id, p.id, u.id
ORDER BY g.starts_at ASC, g.id ASC;
