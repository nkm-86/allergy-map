CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    login_id TEXT NOT NULL COLLATE NOCASE UNIQUE
        CHECK (length(login_id) BETWEEN 4 AND 24 AND login_id NOT GLOB '*[^a-z0-9_]*'),
    nickname TEXT NOT NULL CHECK (length(nickname) BETWEEN 1 AND 30),
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended')),
    session_version INTEGER NOT NULL DEFAULT 1 CHECK (session_version >= 1),
    auto_apply_allergens INTEGER NOT NULL DEFAULT 1 CHECK (auto_apply_allergens IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS auth_attempts (
    kind TEXT NOT NULL CHECK (kind IN ('login_id', 'login_ip', 'register_ip')),
    subject TEXT NOT NULL,
    attempts INTEGER NOT NULL CHECK (attempts >= 0),
    started_at INTEGER NOT NULL,
    expires_at INTEGER NOT NULL CHECK (expires_at > started_at),
    PRIMARY KEY (kind, subject)
);

CREATE INDEX IF NOT EXISTS idx_auth_attempts_expiry ON auth_attempts(expires_at);
