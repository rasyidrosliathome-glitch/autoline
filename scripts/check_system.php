<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../config/database.php';
try {
 $db=Database::connect();
 $expected=json_decode('{"repair_tasks": "phase53_repairs.sql", "job_parts": "phase53_repairs.sql", "vehicle_inspections": "phase84_workshop.sql", "repair_evidence": "phase84_workshop.sql", "part_photos": "phase84_workshop.sql", "audit_logs": "phase7_admin.sql", "tow_driver_jobs": "phase93_drivers.sql", "roadside_towing_links": "phase103_roadside_conversion.sql", "service_rates": "service_pricing.sql", "appointment_labour_rates": "service_pricing.sql", "vehicle_oil_reminders": "garage_maintenance.sql", "job_assignments": "phase5_assignments.sql", "quote_lines": "quote_pricing.sql", "quote_part_usage": "quote_pricing.sql", "roadside_requests": "phase101_roadside.sql", "users": "autoline_db.sql", "customers": "autoline_db.sql", "employees": "autoline_db.sql", "branches": "autoline_db.sql", "vehicles": "autoline_db.sql", "roles": "phase3_auth.sql", "user_roles": "phase3_auth.sql", "service_categories": "phase4_customer.sql", "appointments": "phase4_customer.sql", "repair_updates": "phase4_customer.sql", "repair_requests": "phase4_customer.sql", "employee_photos": "employee_photos.sql", "workshop_closures": "appointment_schedule.sql", "billing_prices": "phase81_billing.sql", "billing_invoices": "phase81_billing.sql", "billing_items": "phase81_billing.sql", "billing_payments": "phase81_billing.sql", "towing_requests": "phase91_towing.sql", "tow_trucks": "phase92_fleet.sql", "tow_dispatches": "phase92_fleet.sql", "tow_truck_photos": "tow_truck_photos.sql", "tow_rates": "phase95_tow_billing.sql", "tow_charges": "phase95_tow_billing.sql", "roadside_jobs": "phase102_roadside.sql", "notification_reads": "phase83_experience.sql", "service_feedback": "phase83_experience.sql", "roadside_rates": "phase104_roadside_billing.sql", "roadside_quotes": "phase104_roadside_billing.sql", "contact_enquiries": "phase82_recruitment.sql", "vacancies": "phase82_recruitment.sql", "job_applications": "phase82_recruitment.sql", "part_categories": "phase6_inventory.sql", "suppliers": "phase6_inventory.sql", "parts": "phase6_inventory.sql", "purchase_orders": "phase6_inventory.sql", "purchase_order_items": "phase6_inventory.sql", "stock_transactions": "phase6_inventory.sql"}',true,512,JSON_THROW_ON_ERROR);
 $columns=json_decode('{"appointments": ["appointment_time", "requested_services"], "suppliers": ["active"], "towing_requests": ["billing_preference"], "billing_invoices": ["towing_request_id", "roadside_request_id"]}',true,512,JSON_THROW_ON_ERROR);
 $actual=$db->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_NUM);
 $found=[]; foreach($actual as [$t,$c]) $found[$t][$c]=true;
 $issues=0;
 echo "AUTOLINE | Database readiness check\nRead-only: no records changed.\n\n";
 foreach($expected as $t=>$migration) {
  if (!isset($found[$t])) { echo "MISSING TABLE: $t (database/$migration)\n"; $issues++; }
 }
 foreach($columns as $t=>$list) foreach($list as $c) if(isset($found[$t]) && !isset($found[$t][$c])) { echo "MISSING COLUMN: $t.$c\n"; $issues++; }
 echo "\nTables checked: ".count($expected)."\nIssues: $issues\n";
 echo $issues ? "Review missing migrations before testing. Do not blindly rerun ALTER statements.\n" : "Required table names and selected migration columns found. Workflow testing is still required.\n";
 exit($issues ? 1 : 0);
} catch(Throwable $e) { fwrite(STDERR,"Database check failed: ".$e->getMessage().PHP_EOL); exit(2); }
