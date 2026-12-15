USE autoline_db;
CREATE TABLE IF NOT EXISTS roadside_rates (assistance_type VARCHAR(30) PRIMARY KEY, price DECIMAL(10,2) NOT NULL) ENGINE=InnoDB;
INSERT IGNORE INTO roadside_rates VALUES ('battery',50),('tyre',40),('fuel',40),('troubleshooting',50);
CREATE TABLE IF NOT EXISTS roadside_quotes (quote_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_id INT UNSIGNED NOT NULL, base_price DECIMAL(10,2) NOT NULL, extra_price DECIMAL(10,2) NOT NULL, description VARCHAR(255) NOT NULL, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(request_id) REFERENCES roadside_requests(request_id)) ENGINE=InnoDB;
ALTER TABLE billing_invoices ADD roadside_request_id INT UNSIGNED NULL UNIQUE, ADD FOREIGN KEY (roadside_request_id) REFERENCES roadside_requests(request_id);
