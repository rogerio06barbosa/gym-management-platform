DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS class_enrollments;

CREATE TABLE classes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,   -- id for each class
  name TEXT NOT NULL,                     -- Ex: "Morning Flow"
  category TEXT NOT NULL,                 -- Ex: "yoga", "spinning", "boxing"
  day TEXT,                               -- Ex: "Mon", "Tue"
  time_start TEXT,                        -- Ex: "07:00"
  time_end TEXT,                          -- Ex: "08:30"
  location TEXT,                          -- Ex: "Studio A10"
  capacity INTEGER,                       -- Total capacity spots (depends on location)
  enrolled INTEGER DEFAULT 0,             -- Current enrolled spots 
  image_path TEXT                         -- Image logo
);

CREATE TABLE class_enrollments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,  
    user_id INTEGER NOT NULL,
    class_id INTEGER NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_enrollment UNIQUE (user_id, class_id) 
);

INSERT INTO classes (name, category, day, time_start, time_end, location, capacity, enrolled, image_path)
VALUES 
('Morning Flow', 'YOGA', 'Mon', '07:00', '08:30', 'Studio A10', 15, 12, '../content/images/yoga.jpg'),
('Endurance Ride', 'SPINNING', 'Mon', '08:15', '09:45', 'Studio B1', 40, 28, '../content/images/spinning.jpg'),
('Bag Work & Conditioning', 'BOXING', 'Mon', '08:30', '10:00', 'Studio A2', 20, 2, '../content/images/boxing.jpeg'),
('Power Circuit', 'HIIT', 'Mon', '18:00', '20:00', 'Studio B3', 100, 67, '../content/images/hiit.jpg'),
('Flexibility & Balance', 'PILATES', 'Mon', '15:00', '16:15', 'Studio A4', 35, 35, '../content/images/pilates.jpeg'),
('High-Intensity Functional Training', 'CROSSFIT', 'Mon', '9:00', '11:00', 'Studio A8', 50, 49, '../content/images/crossfit.jpg');