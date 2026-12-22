BEGIN IMMEDIATE;
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE COLLATE NOCASE,
    password TEXT,
    nickname TEXT NOT NULL,
    gender TEXT,
    age INTEGER,
    bike_history TEXT,
    bike_name TEXT,
    location_prefecture TEXT,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    demo_until INTEGER
);
CREATE INDEX IF NOT EXISTS users_expiry ON users(demo_until);

CREATE TABLE IF NOT EXISTS rides (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title TEXT NOT NULL DEFAULT '',
    date TEXT NOT NULL,
    departure TEXT NOT NULL,
    destination TEXT NOT NULL,
    distance REAL,
    start_time TEXT,
    return_time TEXT,
    minutes INTEGER,
    cost TEXT NOT NULL DEFAULT '',
    rating INTEGER,
    route TEXT NOT NULL DEFAULT '',
    note TEXT NOT NULL DEFAULT '',
    points TEXT NOT NULL DEFAULT '[]',
    cover TEXT NOT NULL DEFAULT 'fields',
    favorite INTEGER NOT NULL DEFAULT 0,
    sample INTEGER NOT NULL DEFAULT 0,
    legacy_source TEXT,
    legacy_id INTEGER,
    UNIQUE(legacy_source, legacy_id)
);
CREATE INDEX IF NOT EXISTS rides_history ON rides(user_id, date DESC, id DESC);
CREATE TABLE IF NOT EXISTS photos (
    ride_id INTEGER PRIMARY KEY REFERENCES rides(id) ON DELETE CASCADE,
    image BLOB NOT NULL
);
CREATE TABLE IF NOT EXISTS login_failures (
    id TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);
PRAGMA user_version = 1;
COMMIT;
