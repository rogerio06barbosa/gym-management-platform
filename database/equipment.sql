DROP TABLE IF EXISTS equipment;

CREATE TABLE equipment (
  id     INTEGER PRIMARY KEY AUTOINCREMENT,
  name   TEXT NOT NULL,                        -- Ex: "Treadmill"
  status TEXT DEFAULT 'available',              -- "available" or "unavailable"
  image_path TEXT                         -- Image logo
);

INSERT INTO equipment (name, status, image_path) VALUES
('Treadmill 1', 'available', '../content/images/treadmill.jpg'),
('Treadmill 2', 'available', '../content/images/treadmill.jpg'),
('Treadmill 3', 'unavailable', '../content/images/treadmill.jpg'),
('Bike 1', 'available', '../content/images/bike.jpg'),
('Bike 2', 'available', '../content/images/bike.jpg'),
('Bike 3', 'available', '../content/images/bike.jpg'),
('Rowing Machine', 'unavailable', '../content/images/rowing_machine.jpg'),
('Weight Bench 1', 'available', '../content/images/weight_bench.jpg'),
('Weight Bench 2', 'available', '../content/images/weight_bench.jpg'),
('Cable Machine',  'available', '../content/images/cable_machine.jpg');