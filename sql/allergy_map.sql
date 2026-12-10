-- SQLite schema for a fresh database. Use database/init.php to initialize it.
CREATE TABLE restaurants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            genre_code TEXT NOT NULL,
            genre TEXT NOT NULL,
            address TEXT NOT NULL,
            image_path TEXT NOT NULL,
            allergy_tags TEXT NOT NULL,
            allergy_codes TEXT NOT NULL DEFAULT '',
            information_status TEXT NOT NULL,
            source_url TEXT NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        , prefecture_code CHAR(2) NULL, city VARCHAR(100) NULL, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL, updated_at DATETIME NULL);

CREATE TABLE allergy_sources (
 id INTEGER PRIMARY KEY AUTOINCREMENT, restaurant_id INTEGER NOT NULL, source_url VARCHAR(2048) NOT NULL,
 source_type VARCHAR(30) NOT NULL, title VARCHAR(200) NOT NULL,
 verification_status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (verification_status IN ('verified','pending','invalid')),
 checked_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL,
 FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE);

CREATE TABLE allergens (code VARCHAR(30) PRIMARY KEY, name_ja VARCHAR(50) NOT NULL, sort_order INT NOT NULL);

CREATE TABLE source_allergens (
 source_id INTEGER NOT NULL, allergen_code VARCHAR(30) NOT NULL,
 coverage_status VARCHAR(20) NOT NULL DEFAULT 'not_confirmed' CHECK (coverage_status IN ('published','not_confirmed','not_applicable')),
 checked_at DATETIME NULL, free_menu_status VARCHAR(20) NOT NULL DEFAULT 'not_confirmed' CHECK (free_menu_status IN ('available','none','not_confirmed')), PRIMARY KEY(source_id,allergen_code),
 FOREIGN KEY(source_id) REFERENCES allergy_sources(id) ON DELETE CASCADE,
 FOREIGN KEY(allergen_code) REFERENCES allergens(code));

CREATE INDEX idx_location ON restaurants(prefecture_code,city);

CREATE INDEX idx_genre ON restaurants(genre_code);

CREATE INDEX idx_restaurant_status ON allergy_sources(restaurant_id,verification_status);

CREATE INDEX idx_allergen_status ON source_allergens(allergen_code,coverage_status);

CREATE INDEX idx_allergen_free_menu ON source_allergens(allergen_code, free_menu_status);

CREATE TRIGGER source_updated_insert AFTER INSERT ON allergy_sources WHEN NEW.updated_at IS NULL BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END;

CREATE TRIGGER source_updated_change AFTER UPDATE ON allergy_sources WHEN NEW.updated_at IS OLD.updated_at BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END;
