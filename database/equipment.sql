DROP TABLE IF EXISTS equipment;

CREATE TABLE equipment (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  machine_number INTEGER,                             -- Number of the machine (ex: 1, 2)
  name           TEXT NOT NULL,                       -- Ex: "Treadmill"
  status         TEXT DEFAULT 'available',            -- "available" or "unavailable"
  image_path     TEXT,                                -- Image logo
  UNIQUE(name, machine_number)
);

INSERT INTO equipment (machine_number, name, status, image_path) VALUES
(1, 'Treadmill', 'available', '../content/images/treadmill.jpg'),
(2, 'Treadmill', 'available', '../content/images/treadmill.jpg'),
(3, 'Treadmill', 'unavailable', '../content/images/treadmill.jpg'),
(1, 'Bike', 'available', '../content/images/bike.jpg'),
(2, 'Bike', 'available', '../content/images/bike.jpg'),
(3, 'Bike', 'available', '../content/images/bike.jpg'),
(1, 'Rowing Machine', 'unavailable', '../content/images/rowing_machine.jpg'),
(1, 'Weight Bench', 'available', '../content/images/weight_bench.jpg'),
(2, 'Weight Bench', 'available', '../content/images/weight_bench.jpg'),
(1, 'Cable Machine',  'available', '../content/images/cable_machine.jpg');