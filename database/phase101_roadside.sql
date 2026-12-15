USE autoline_db;
CREATE TABLE IF NOT EXISTS roadside_requests (
 request_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 vehicle_id INT UNSIGNED NOT NULL, branch_id INT UNSIGNED NOT NULL,
 assistance_type ENUM('battery','tyre','fuel','troubleshooting') NOT NULL,
 pickup_address VARCHAR(1000) NOT NULL, contact_phone VARCHAR(30) NOT NULL, problem VARCHAR(1000) NOT NULL,
 pickup_date DATE NOT NULL, pickup_time TIME NOT NULL, preference ENUM('urgent','scheduled') NOT NULL,
 status ENUM('pending','cancelled') NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(vehicle_id) REFERENCES vehicles(vehicle_id), FOREIGN KEY(branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB;
