USE autoline_db;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS appointment_time TIME NULL AFTER appointment_date;
CREATE TABLE IF NOT EXISTS workshop_closures (branch_id INT UNSIGNED NOT NULL, closure_date DATE NOT NULL, reason VARCHAR(255) NOT NULL, PRIMARY KEY(branch_id,closure_date), FOREIGN KEY(branch_id) REFERENCES branches(branch_id)) ENGINE=InnoDB;
