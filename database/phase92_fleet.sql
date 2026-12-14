USE autoline_db;
CREATE TABLE IF NOT EXISTS tow_trucks (
 truck_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 branch_id INT UNSIGNED NOT NULL,
 plate_number VARCHAR(30) NOT NULL UNIQUE,
 maintenance TINYINT NOT NULL DEFAULT 0,
 FOREIGN KEY(branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tow_dispatches (
 request_id INT UNSIGNED PRIMARY KEY,
 truck_id INT UNSIGNED NOT NULL,
 active_truck_id INT UNSIGNED NULL UNIQUE,
 dispatched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL,
 outcome ENUM('active','delivered','cancelled') NOT NULL DEFAULT 'active',
 FOREIGN KEY(request_id) REFERENCES towing_requests(request_id),
 FOREIGN KEY(truck_id) REFERENCES tow_trucks(truck_id),
 FOREIGN KEY(active_truck_id) REFERENCES tow_trucks(truck_id)
) ENGINE=InnoDB;
INSERT IGNORE INTO tow_trucks(branch_id,plate_number)
SELECT b.branch_id, CONCAT('DEMO-TT-',b.branch_id,'-',n.num)
FROM branches b CROSS JOIN (SELECT 1 num UNION ALL SELECT 2) n
WHERE b.branch_status='active';
