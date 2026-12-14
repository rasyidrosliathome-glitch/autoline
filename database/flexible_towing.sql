USE autoline_db;
ALTER TABLE towing_requests ADD billing_preference ENUM('combined','separate') NOT NULL DEFAULT 'combined';
ALTER TABLE tow_charges MODIFY appointment_id INT UNSIGNED NULL;
ALTER TABLE billing_invoices MODIFY appointment_id INT UNSIGNED NULL, ADD towing_request_id INT UNSIGNED NULL UNIQUE, ADD FOREIGN KEY (towing_request_id) REFERENCES towing_requests(request_id);
