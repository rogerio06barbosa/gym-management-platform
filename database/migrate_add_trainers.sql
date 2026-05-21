
ALTER TABLE classes ADD COLUMN trainer_id INTEGER REFERENCES trainers(id);

CREATE UNIQUE INDEX IF NOT EXISTS idx_classes_name_day ON classes(name, day);

UPDATE classes SET trainer_id = (SELECT id FROM trainers WHERE name = 'JCL')             WHERE category = 'YOGA';
UPDATE classes SET trainer_id = (SELECT id FROM trainers WHERE name = 'Rogério Barbosa') WHERE category = 'SPINNING';
UPDATE classes SET trainer_id = (SELECT id FROM trainers WHERE name = 'Rogério Barbosa') WHERE category = 'BOXING';
UPDATE classes SET trainer_id = (SELECT id FROM trainers WHERE name = 'Gonçalo Azevedo') WHERE category = 'HIIT';
UPDATE classes SET trainer_id = (SELECT id FROM trainers WHERE name = 'JCL')             WHERE category = 'PILATES';
UPDATE classes SET trainer_id = (SELECT id FROM trainers WHERE name = 'Gonçalo Azevedo') WHERE category = 'CROSSFIT';

INSERT OR IGNORE INTO classes (name, category, day, time_start, time_end, location, capacity, enrolled, image_path, trainer_id) VALUES
('Evening Flow',         'YOGA',     'Tue', '19:00', '20:30', 'Studio A10', 15,  5,  '../content/images/yoga.jpg',     (SELECT id FROM trainers WHERE name = 'JCL')),
('Sprint & Burn',        'HIIT',     'Wed', '07:00', '08:00', 'Studio B3',  30,  18, '../content/images/hiit.jpg',     (SELECT id FROM trainers WHERE name = 'Gonçalo Azevedo')),
('Wednesday Ride',       'SPINNING', 'Wed', '12:00', '13:00', 'Studio B1',  40,  40, '../content/images/spinning.jpg', (SELECT id FROM trainers WHERE name = 'Rogério Barbosa')),
('Fight Night Prep',     'BOXING',   'Thu', '18:00', '19:30', 'Studio A2',  20,  7,  '../content/images/boxing.jpeg',  (SELECT id FROM trainers WHERE name = 'João Mucha')),
('Deep Stretch Pilates', 'PILATES',  'Fri', '09:00', '10:00', 'Studio A4',  35,  22, '../content/images/pilates.jpeg', (SELECT id FROM trainers WHERE name = 'JCL')),
('Saturday CrossFit',    'CROSSFIT', 'Sat', '10:00', '12:00', 'Studio A8',  50,  31, '../content/images/crossfit.jpg', (SELECT id FROM trainers WHERE name = 'Gonçalo Azevedo'));