CREATE TABLE IF NOT EXISTS restaurant_bookmarks (
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    restaurant_id INTEGER NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id, restaurant_id)
);
CREATE INDEX IF NOT EXISTS idx_bookmarks_recent
ON restaurant_bookmarks(user_id, created_at DESC, restaurant_id DESC);
