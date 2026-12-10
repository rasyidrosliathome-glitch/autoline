USE autoline_db;
CREATE TABLE IF NOT EXISTS repair_tasks (
 task_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 appointment_id INT UNSIGNED NOT NULL,
 task_name VARCHAR(150) NOT NULL,
 status ENUM('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
 request_id INT UNSIGNED NULL UNIQUE,
 FOREIGN KEY(appointment_id) REFERENCES appointments(appointment_id),
 FOREIGN KEY(request_id) REFERENCES repair_requests(request_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS job_parts (
 part_usage_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 appointment_id INT UNSIGNED NOT NULL,
 part_name VARCHAR(150) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(appointment_id) REFERENCES appointments(appointment_id)
) ENGINE=InnoDB;
