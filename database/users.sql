DROP TABLE IF EXISTS User;

CREATE TABLE User (
    UserId INTEGER PRIMARY KEY AUTOINCREMENT,
    FirstName TEXT NOT NULL,
    LastName TEXT NOT NULL,
    Email TEXT NOT NULL UNIQUE,
    Password TEXT NOT NULL,
    Username TEXT,
    Photo_path TEXT
);