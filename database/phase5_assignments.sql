USE autoline_db;
CREATE TABLE IF NOT EXISTS job_assignments (
 appointment_id INT UNSIGNED PRIMARY KEY,
 mechanic_id INT UNSIGNED NOT NULL,
 assigned_by INT UNSIGNED NOT NULL,
 assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id),
 FOREIGN KEY (mechanic_id) REFERENCES employees(employee_id),
 FOREIGN KEY (assigned_by) REFERENCES users(user_id),
 INDEX (mechanic_id)
) ENGINE=InnoDB;
