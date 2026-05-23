CREATE TABLE IF NOT EXISTS notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES User(UserId),
    type TEXT NOT NULL,
    title TEXT NOT NULL,
    message TEXT NOT NULL,
    is_read INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip TEXT NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS membership_plans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    price REAL NOT NULL,
    description TEXT,
    max_classes_per_week INTEGER,
    features TEXT
);

INSERT OR IGNORE INTO membership_plans (id, name, price, description, max_classes_per_week, features) VALUES
(1, 'Free',    0.00,  'Basic access to the gym.', 2, 'Access to 2 classes/week|Equipment viewing'),
(2, 'Basic',   9.99,  'Great for casual gym-goers.', 5, 'Access to 5 classes/week|Equipment viewing|Class cancellation'),
(3, 'Premium', 24.99, 'Full access to everything.', 999, 'Unlimited classes|Priority enrollment|Waitlist access|Equipment reservation|Personal trainer profiles');

CREATE TABLE IF NOT EXISTS user_memberships (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES User(UserId),
    plan_id INTEGER NOT NULL REFERENCES membership_plans(id),
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id)
);

CREATE TABLE IF NOT EXISTS class_waitlist (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES User(UserId),
    class_id INTEGER NOT NULL REFERENCES classes(id),
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id, class_id)
);