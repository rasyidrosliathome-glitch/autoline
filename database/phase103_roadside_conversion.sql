USE autoline_db;
CREATE TABLE IF NOT EXISTS roadside_towing_links (
 roadside_request_id INT UNSIGNED PRIMARY KEY,
 towing_request_id INT UNSIGNED NOT NULL UNIQUE,
 converted_by INT UNSIGNED NOT NULL,
 converted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(roadside_request_id) REFERENCES roadside_requests(request_id),
 FOREIGN KEY(towing_request_id) REFERENCES towing_requests(request_id),
 FOREIGN KEY(converted_by) REFERENCES users(user_id)
) ENGINE=InnoDB;
