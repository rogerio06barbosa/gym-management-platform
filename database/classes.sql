DROP TABLE IF EXISTS classes;

CREATE TABLE classes (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,         -- Ex: "Morning Flow"
  category    TEXT NOT NULL,         -- Ex: "YOGA", "HIIT", "SPINNING"
  day         TEXT,                  -- Ex: "Mon", "Tue"
  time_start  TEXT,                  -- Ex: "07:00"
  time_end    TEXT,                  -- Ex: "08:30"
  location    TEXT,                  -- Ex: "Studio A10"
  capacity    INTEGER,               -- Total spots
  enrolled    INTEGER DEFAULT 0,     -- Current enrolled
  image_path  TEXT                   -- Ex: "content/images/yoga.jpg"
);

INSERT INTO classes (name, category, day, time_start, time_end, location, capacity, enrolled, image_path) VALUES
('Morning Flow',                     'YOGA',     'Mon', '07:00', '08:30', 'Studio A10', 15,  12, 'content/images/yoga.jpg'),
('Power Circuit',                    'HIIT',     'Mon', '18:00', '20:00', 'Studio B3',  100, 67, 'content/images/hiit.jpg'),
('Endurance Ride',                   'SPINNING', 'Mon', '08:15', '09:45', 'Studio B1',  40,  28, 'content/images/spinning.jpg'),
('Core & Balance',                   'PILATES',  'Tue', '10:00', '11:00', 'Studio A4',  35,  13, 'content/images/pilates.jpeg'),
('Bag Work & Conditioning',          'BOXING',   'Mon', '08:30', '10:00', 'Studio A2',  20,  2,  'content/images/boxing.jpeg'),
('High-Intensity Functional Training','CROSSFIT', 'Mon', '09:00', '11:00', 'Studio A8',  50,  49, 'content/images/crossfit.jpg');