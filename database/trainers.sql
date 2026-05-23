DROP TABLE IF EXISTS trainers;

CREATE TABLE trainers (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  name           TEXT NOT NULL,       -- Ex: "Gonçalo Azevedo"
  specialization TEXT,                -- Ex: "HIIT · Strength"
  certifications TEXT,                -- Ex: "First Aid & CPR"
  rating         REAL DEFAULT 5.0,    -- Ex: 4.9
  bio            TEXT,                -- Short trainer description
  image_path     TEXT,                -- Ex: "content/images/trainer1.jpg"
  user_id        INTEGER REFERENCES User(UserId)
);

INSERT INTO trainers (name, specialization, rating, bio) VALUES
('Gonçalo Azevedo', 'HIIT · Strength',   4.9, 'Certified personal trainer specialising in high-intensity training and functional movement.'),
('Rogério Barbosa', 'Spinning · Boxing', 4.6, 'Indoor cycling and boxing coach with 8 years of experience.'),
('João Mucha',      'Box · Core',        4.8, 'Boxing specialist focused on core strength and functional fitness.'),
('JCL',            'Pilates · Yoga',    4.7, 'Pilates and yoga instructor dedicated to flexibility and mind-body balance.');