USE autoline_db;
ALTER TABLE appointments ADD COLUMN requested_services TEXT NULL;
ALTER TABLE billing_items MODIFY description TEXT NOT NULL;
INSERT IGNORE INTO service_categories(service_name,active) VALUES ('Custom service request',0);
