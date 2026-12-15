CREATE TABLE IF NOT EXISTS restaurant_visits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    restaurant_id INTEGER NOT NULL REFERENCES restaurants(id) ON DELETE RESTRICT,
    visited_on TEXT NOT NULL CHECK (
        visited_on GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'
        AND date(visited_on, '+0 days') IS visited_on
    ),
    meal_name TEXT NOT NULL DEFAULT '' CHECK (length(meal_name) <= 200),
    memo TEXT NOT NULL DEFAULT '' CHECK (length(memo) <= 2000),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_visits_user_date
    ON restaurant_visits(user_id, visited_on DESC, created_at DESC, id DESC);
CREATE INDEX IF NOT EXISTS idx_visits_user_restaurant_date
    ON restaurant_visits(user_id, restaurant_id, visited_on DESC, created_at DESC, id DESC);
