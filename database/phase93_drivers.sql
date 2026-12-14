USE autoline_db;
ALTER TABLE users MODIFY role ENUM('customer','mechanic','inventory','admin','driver') NOT NULL DEFAULT 'customer';
INSERT IGNORE INTO roles(role_name) VALUES ('driver');
CREATE TABLE IF NOT EXISTS tow_driver_jobs (
 request_id INT UNSIGNED PRIMARY KEY,
 driver_id INT UNSIGNED NOT NULL,
 active_driver_id INT UNSIGNED NULL UNIQUE,
 stage ENUM('assigned','en_route','arrived','collected','delivered','cancelled') NOT NULL DEFAULT 'assigned',
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES tow_dispatches(request_id),
 FOREIGN KEY(driver_id) REFERENCES users(user_id),
 FOREIGN KEY(active_driver_id) REFERENCES users(user_id)
) ENGINE=InnoDB;
