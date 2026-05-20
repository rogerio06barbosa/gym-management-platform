DROP TABLE IF EXISTS equipment;

CREATE TABLE equipment (
  id     INTEGER PRIMARY KEY AUTOINCREMENT,
  name   TEXT NOT NULL,                        -- Ex: "Treadmill"
  status TEXT DEFAULT 'available'              -- "available" or "unavailable"
);

INSERT INTO equipment (name, status) VALUES
('Treadmill 1',    'available'),
('Treadmill 2',    'available'),
('Treadmill 3',    'unavailable'),
('Bike 1',         'available'),
('Bike 2',         'available'),
('Bike 3',         'available'),
('Rowing Machine', 'unavailable'),
('Weight Bench 1', 'available'),
('Weight Bench 2', 'available'),
('Cable Machine',  'available');