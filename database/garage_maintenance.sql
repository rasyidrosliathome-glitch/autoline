USE autoline_db;
CREATE TABLE IF NOT EXISTS vehicle_oil_reminders (
 vehicle_id INT UNSIGNED PRIMARY KEY,
 last_km INT UNSIGNED NOT NULL,
 last_date DATE NOT NULL,
 interval_km INT UNSIGNED NOT NULL DEFAULT 10000,
 interval_months INT UNSIGNED NOT NULL DEFAULT 6,
 FOREIGN KEY(vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE
) ENGINE=InnoDB;
