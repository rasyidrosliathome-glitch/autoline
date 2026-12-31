-- Autoline, fresh empty hosted database only. Select the database first.
-- DDL only for 39 application tables, plus sessions, vehicle storage and reference settings.
-- No source records, DML from backups, counters, credentials, uploads or destructive resets.
CREATE TABLE `appointments` (
  `appointment_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` int UNSIGNED NOT NULL,
  `branch_id` int UNSIGNED NOT NULL,
  `service_id` int UNSIGNED NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time DEFAULT NULL,
  `notes` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('pending','confirmed','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `requested_services` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`appointment_id`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `service_id` (`service_id`),
  KEY `idx_al_arrival` (`branch_id`,`appointment_date`,`appointment_time`,`status`),
  KEY `idx_al_date_status` (`appointment_date`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_labour_rates` (
  `appointment_id` int UNSIGNED NOT NULL,
  `service_id` int UNSIGNED NOT NULL,
  `service_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `labour` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`appointment_id`,`service_id`),
  KEY `service_id` (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `audit_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_id` int UNSIGNED NOT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`audit_id`),
  KEY `actor_id` (`actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `billing_invoices` (
  `invoice_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` int UNSIGNED DEFAULT NULL,
  `customer_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total` decimal(12,2) UNSIGNED NOT NULL,
  `issued_by` int UNSIGNED NOT NULL,
  `issued_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`invoice_id`),
  UNIQUE KEY `appointment_id` (`appointment_id`),
  KEY `issued_by` (`issued_by`),
  KEY `idx_al_invoice_date` (`issued_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `billing_items` (
  `item_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` int UNSIGNED NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `unit_price` decimal(10,2) UNSIGNED NOT NULL,
  PRIMARY KEY (`item_id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `billing_payments` (
  `payment_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` int UNSIGNED NOT NULL,
  `method` enum('cash','counter_qr','card_demo','bank_demo') COLLATE utf8mb4_unicode_ci NOT NULL,
  `bank_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `amount` decimal(12,2) UNSIGNED NOT NULL,
  `status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `submitted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_at` datetime DEFAULT NULL,
  `verified_by` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`payment_id`),
  KEY `verified_by` (`verified_by`),
  KEY `invoice_id` (`invoice_id`,`status`),
  KEY `idx_al_verified_date` (`status`,`verified_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `billing_prices` (
  `part_id` int UNSIGNED NOT NULL,
  `selling_price` decimal(10,2) UNSIGNED NOT NULL,
  PRIMARY KEY (`part_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `branches` (
  `branch_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `contact_enquiries` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('new','read','resolved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `reply` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customers` (
  `customer_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `employee_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `employee_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `job_title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `availability` enum('available','busy','off_duty') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `hired_at` date DEFAULT NULL,
  PRIMARY KEY (`employee_id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `employee_code` (`employee_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_photos` (
  `user_id` int UNSIGNED NOT NULL,
  `mime` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo` mediumblob NOT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_applications` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `vacancy_id` int UNSIGNED NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resume` mediumblob,
  `status` enum('new','shortlisted','accepted','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `employee_user_id` int UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_user_id` (`employee_user_id`),
  KEY `vacancy_id` (`vacancy_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_assignments` (
  `appointment_id` int UNSIGNED NOT NULL,
  `mechanic_id` int UNSIGNED NOT NULL,
  `assigned_by` int UNSIGNED NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_id`),
  KEY `assigned_by` (`assigned_by`),
  KEY `mechanic_id` (`mechanic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_parts` (
  `part_usage_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` int UNSIGNED NOT NULL,
  `part_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`part_usage_id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `idx_al_usage_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notification_reads` (
  `user_id` int UNSIGNED NOT NULL,
  `event_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`event_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `parts` (
  `part_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` int UNSIGNED NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL,
  `stock` int UNSIGNED NOT NULL DEFAULT '0',
  `reorder_level` int UNSIGNED NOT NULL DEFAULT '5',
  PRIMARY KEY (`part_id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `part_categories` (
  `category_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `part_photos` (
  `part_id` int UNSIGNED NOT NULL,
  `mime` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_data` mediumblob NOT NULL,
  PRIMARY KEY (`part_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_orders` (
  `order_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_id` int UNSIGNED NOT NULL,
  `status` enum('ordered','received','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ordered',
  `created_by` int UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_order_items` (
  `order_id` int UNSIGNED NOT NULL,
  `part_id` int UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL,
  PRIMARY KEY (`order_id`,`part_id`),
  KEY `part_id` (`part_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quote_lines` (
  `line_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id` int UNSIGNED NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `part_id` int UNSIGNED DEFAULT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  PRIMARY KEY (`line_id`),
  KEY `request_id` (`request_id`),
  KEY `part_id` (`part_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quote_part_usage` (
  `part_usage_id` int UNSIGNED NOT NULL,
  `line_id` int UNSIGNED NOT NULL,
  PRIMARY KEY (`part_usage_id`),
  KEY `line_id` (`line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `repair_evidence` (
  `evidence_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` int UNSIGNED NOT NULL,
  `stage` enum('before','after') COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_data` mediumblob NOT NULL,
  `uploaded_by` int UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`evidence_id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `uploaded_by` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `repair_requests` (
  `request_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` int UNSIGNED NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) UNSIGNED NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at` datetime DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  KEY `idx_al_request_status` (`appointment_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `repair_tasks` (
  `task_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` int UNSIGNED NOT NULL,
  `task_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','in_progress','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `request_id` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`task_id`),
  UNIQUE KEY `request_id` (`request_id`),
  KEY `idx_al_task_status` (`appointment_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `repair_updates` (
  `update_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `appointment_id` int UNSIGNED NOT NULL,
  `task_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','in_progress','completed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`update_id`),
  KEY `appointment_id` (`appointment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `role_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_categories` (
  `service_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `active` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`service_id`),
  UNIQUE KEY `service_name` (`service_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_feedback` (
  `appointment_id` int UNSIGNED NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_rates` (
  `service_id` int UNSIGNED NOT NULL,
  `labour` decimal(10,2) NOT NULL,
  PRIMARY KEY (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_transactions` (
  `transaction_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `part_id` int UNSIGNED NOT NULL,
  `quantity_change` int NOT NULL,
  `balance_after` int UNSIGNED NOT NULL,
  `reason` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` int UNSIGNED NOT NULL,
  `order_id` int UNSIGNED DEFAULT NULL,
  `part_usage_id` int UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `part_usage_id` (`part_usage_id`),
  KEY `part_id` (`part_id`),
  KEY `actor_id` (`actor_id`),
  KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `suppliers` (
  `supplier_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `user_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('customer','mechanic','inventory','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `account_status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_roles` (
  `user_id` int UNSIGNED NOT NULL,
  `role_id` int UNSIGNED NOT NULL,
  `assigned_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `role_id` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vacancies` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('mechanic','inventory') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  PRIMARY KEY (`id`),
  UNIQUE KEY `title` (`title`,`location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vehicles` (
  `vehicle_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` int UNSIGNED NOT NULL,
  `plate_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mileage` int UNSIGNED NOT NULL DEFAULT '0',
  `manufacture_year` year DEFAULT NULL,
  `brand` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`vehicle_id`),
  UNIQUE KEY `plate_number` (`plate_number`),
  KEY `fk_vehicles_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vehicle_oil_reminders` (
  `vehicle_id` int UNSIGNED NOT NULL,
  `last_km` int UNSIGNED NOT NULL,
  `last_date` date NOT NULL,
  `interval_km` int UNSIGNED NOT NULL DEFAULT '10000',
  `interval_months` int UNSIGNED NOT NULL DEFAULT '6',
  PRIMARY KEY (`vehicle_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `workshop_closures` (
  `branch_id` int UNSIGNED NOT NULL,
  `closure_date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`branch_id`,`closure_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `appointments` ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`);
ALTER TABLE `appointments` ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`branch_id`);
ALTER TABLE `appointments` ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `service_categories` (`service_id`);
ALTER TABLE `appointment_labour_rates` ADD CONSTRAINT `appointment_labour_rates_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `appointment_labour_rates` ADD CONSTRAINT `appointment_labour_rates_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `service_categories` (`service_id`);
ALTER TABLE `audit_logs` ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `users` (`user_id`);
ALTER TABLE `billing_invoices` ADD CONSTRAINT `billing_invoices_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `billing_invoices` ADD CONSTRAINT `billing_invoices_ibfk_2` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`);
ALTER TABLE `billing_items` ADD CONSTRAINT `billing_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `billing_invoices` (`invoice_id`);
ALTER TABLE `billing_payments` ADD CONSTRAINT `billing_payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `billing_invoices` (`invoice_id`);
ALTER TABLE `billing_payments` ADD CONSTRAINT `billing_payments_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`);
ALTER TABLE `billing_prices` ADD CONSTRAINT `billing_prices_ibfk_1` FOREIGN KEY (`part_id`) REFERENCES `parts` (`part_id`);
ALTER TABLE `customers` ADD CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
ALTER TABLE `employees` ADD CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
ALTER TABLE `employee_photos` ADD CONSTRAINT `employee_photos_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
ALTER TABLE `job_applications` ADD CONSTRAINT `job_applications_ibfk_1` FOREIGN KEY (`vacancy_id`) REFERENCES `vacancies` (`id`);
ALTER TABLE `job_applications` ADD CONSTRAINT `job_applications_ibfk_2` FOREIGN KEY (`employee_user_id`) REFERENCES `users` (`user_id`);
ALTER TABLE `job_assignments` ADD CONSTRAINT `job_assignments_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `job_assignments` ADD CONSTRAINT `job_assignments_ibfk_2` FOREIGN KEY (`mechanic_id`) REFERENCES `employees` (`employee_id`);
ALTER TABLE `job_assignments` ADD CONSTRAINT `job_assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`);
ALTER TABLE `job_parts` ADD CONSTRAINT `job_parts_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `notification_reads` ADD CONSTRAINT `notification_reads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
ALTER TABLE `parts` ADD CONSTRAINT `parts_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `part_categories` (`category_id`);
ALTER TABLE `part_photos` ADD CONSTRAINT `part_photos_ibfk_1` FOREIGN KEY (`part_id`) REFERENCES `parts` (`part_id`);
ALTER TABLE `purchase_orders` ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`);
ALTER TABLE `purchase_orders` ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);
ALTER TABLE `purchase_order_items` ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `purchase_orders` (`order_id`);
ALTER TABLE `purchase_order_items` ADD CONSTRAINT `purchase_order_items_ibfk_2` FOREIGN KEY (`part_id`) REFERENCES `parts` (`part_id`);
ALTER TABLE `quote_lines` ADD CONSTRAINT `quote_lines_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `repair_requests` (`request_id`);
ALTER TABLE `quote_lines` ADD CONSTRAINT `quote_lines_ibfk_2` FOREIGN KEY (`part_id`) REFERENCES `parts` (`part_id`);
ALTER TABLE `quote_part_usage` ADD CONSTRAINT `quote_part_usage_ibfk_1` FOREIGN KEY (`part_usage_id`) REFERENCES `job_parts` (`part_usage_id`);
ALTER TABLE `quote_part_usage` ADD CONSTRAINT `quote_part_usage_ibfk_2` FOREIGN KEY (`line_id`) REFERENCES `quote_lines` (`line_id`);
ALTER TABLE `repair_evidence` ADD CONSTRAINT `repair_evidence_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `repair_evidence` ADD CONSTRAINT `repair_evidence_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`);
ALTER TABLE `repair_requests` ADD CONSTRAINT `repair_requests_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `repair_tasks` ADD CONSTRAINT `repair_tasks_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `repair_tasks` ADD CONSTRAINT `repair_tasks_ibfk_2` FOREIGN KEY (`request_id`) REFERENCES `repair_requests` (`request_id`);
ALTER TABLE `repair_updates` ADD CONSTRAINT `repair_updates_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `service_feedback` ADD CONSTRAINT `service_feedback_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`);
ALTER TABLE `service_rates` ADD CONSTRAINT `service_rates_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service_categories` (`service_id`);
ALTER TABLE `stock_transactions` ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`part_id`) REFERENCES `parts` (`part_id`);
ALTER TABLE `stock_transactions` ADD CONSTRAINT `stock_transactions_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`user_id`);
ALTER TABLE `stock_transactions` ADD CONSTRAINT `stock_transactions_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `purchase_orders` (`order_id`);
ALTER TABLE `stock_transactions` ADD CONSTRAINT `stock_transactions_ibfk_4` FOREIGN KEY (`part_usage_id`) REFERENCES `job_parts` (`part_usage_id`);
ALTER TABLE `user_roles` ADD CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
ALTER TABLE `user_roles` ADD CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE;
ALTER TABLE `vehicles` ADD CONSTRAINT `fk_vehicles_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE;
ALTER TABLE `vehicle_oil_reminders` ADD CONSTRAINT `vehicle_oil_reminders_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE;
ALTER TABLE `workshop_closures` ADD CONSTRAINT `workshop_closures_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`branch_id`);

CREATE TABLE autoline_sessions (
  sid CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
  payload MEDIUMBLOB NOT NULL,
  expires_at BIGINT NOT NULL,
  KEY autoline_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE autoline_vehicle_files (
  filename VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
  mime VARCHAR(32) NOT NULL,
  photo MEDIUMBLOB NOT NULL
) ENGINE=InnoDB;

-- Reference settings only. No users, passwords, vehicles or imported business records.
INSERT INTO roles(role_name) VALUES ('customer'),('mechanic'),('inventory'),('admin');
INSERT INTO branches(branch_name,address) VALUES ('Autoline Workshop','Demo workshop');
INSERT INTO service_categories(service_name,active) VALUES
  ('Oil and filter change',1),('Tyre service',1),('Brake service',1),
  ('Battery service',1),('Air conditioning',1),('General inspection',1),
  ('Wheel alignment',1),('Engine diagnostics',1),('Custom service request',0);
INSERT INTO service_rates(service_id,labour) SELECT service_id,CASE LOWER(service_name) WHEN 'oil and filter change' THEN 30 WHEN 'brake service' THEN 60 WHEN 'battery service' THEN 20 WHEN 'air conditioning' THEN 80 WHEN 'general inspection' THEN 50 WHEN 'wheel alignment' THEN 40 WHEN 'engine diagnostics' THEN 80 END FROM service_categories WHERE LOWER(service_name) IN ('oil and filter change','brake service','battery service','air conditioning','general inspection','wheel alignment','engine diagnostics');
