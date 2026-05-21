DROP TABLE IF EXISTS User;

CREATE TABLE User (
    UserId INTEGER PRIMARY KEY AUTOINCREMENT,
    FirstName TEXT NOT NULL,
    LastName TEXT NOT NULL,
    Address TEXT,
    City TEXT,
    State TEXT,
    Country TEXT,
    PostalCode TEXT,
    Phone TEXT,
    Email TEXT NOT NULL UNIQUE,
    Password TEXT NOT NULL
);