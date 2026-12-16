<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../config/database.php';
$db=Database::connect();
function rows($sql){global $db;return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);}
function run($sql){global $db;$db->exec($sql);}
try{
if($db->query('SELECT DATABASE()')->fetchColumn()!=='autoline_db')throw new Exception('Wrong database');
if(rows("SHOW TABLES LIKE 'towing_requests'"))throw new Exception('Complete V7.3 first');
$c=rows('SELECT c.customer_id,u.user_id,u.full_name FROM customers c JOIN users u USING(user_id) ORDER BY c.customer_id');
$m=rows("SELECT e.employee_id,u.user_id,u.full_name FROM employees e JOIN users u USING(user_id) JOIN user_roles ur ON ur.user_id=u.user_id JOIN roles r ON r.role_id=ur.role_id WHERE r.role_name='mechanic' ORDER BY e.employee_id");
$cu=[1,3,9,10,11,12];$mu=[15,16,17,18];
foreach($c as $r)echo (in_array($r['user_id'],$cu)?'REMOVE ':'KEEP ').'Customer '.$r['full_name'].PHP_EOL;
foreach($m as $r)echo (in_array($r['user_id'],$mu)?'REMOVE ':'KEEP ').'Mechanic '.$r['full_name'].PHP_EOL;
if(($argv[1]??'')!=='APPLY-CLEANUP'){echo "Preview only. Back up before running with APPLY-CLEANUP.\n";exit;}
if(count($c)!==12||count($m)!==8||count(array_filter($c,fn($r)=>in_array($r['user_id'],$cu)))!==6||count(array_filter($m,fn($r)=>in_array($r['user_id'],$mu)))!==4)throw new Exception('Account counts differ from backup; no changes made');
$other=rows("SELECT ur.user_id,r.role_name FROM user_roles ur JOIN roles r USING(role_id) WHERE (ur.user_id IN (15,16,17,18) AND r.role_name<>'mechanic') OR (ur.user_id IN (1,3,9,10,11,12) AND r.role_name<>'customer')");
if($other)throw new Exception('Selected account has another role; no changes made');
$db->beginTransaction();
run('CREATE TEMPORARY TABLE clean_users (id INT UNSIGNED PRIMARY KEY)');run('INSERT INTO clean_users VALUES (1),(3),(9),(10),(11),(12),(15),(16),(17),(18)');
run('CREATE TEMPORARY TABLE clean_jobs (id INT UNSIGNED PRIMARY KEY)');run("INSERT INTO clean_jobs SELECT a.appointment_id FROM appointments a JOIN vehicles v USING(vehicle_id) JOIN customers c USING(customer_id) WHERE c.user_id IN (1,3,9,10,11,12)");
run('CREATE TEMPORARY TABLE clean_bills (id INT UNSIGNED PRIMARY KEY)');run('INSERT INTO clean_bills SELECT invoice_id FROM billing_invoices WHERE appointment_id IN (SELECT id FROM clean_jobs)');
run('DELETE FROM billing_payments WHERE invoice_id IN (SELECT id FROM clean_bills)');run('DELETE FROM billing_items WHERE invoice_id IN (SELECT id FROM clean_bills)');run('DELETE FROM billing_invoices WHERE invoice_id IN (SELECT id FROM clean_bills)');
run('DELETE q FROM quote_part_usage q JOIN job_parts p USING(part_usage_id) WHERE p.appointment_id IN (SELECT id FROM clean_jobs)');run('DELETE q FROM quote_part_usage q JOIN quote_lines l USING(line_id) JOIN repair_requests r USING(request_id) WHERE r.appointment_id IN (SELECT id FROM clean_jobs)');
run('UPDATE stock_transactions s JOIN job_parts p USING(part_usage_id) SET s.part_usage_id=NULL WHERE p.appointment_id IN (SELECT id FROM clean_jobs)');
foreach(['repair_tasks','repair_updates','repair_evidence','service_feedback','appointment_labour_rates','job_assignments','job_parts'] as $t)run("DELETE FROM $t WHERE appointment_id IN (SELECT id FROM clean_jobs)");
run('DELETE l FROM quote_lines l JOIN repair_requests r USING(request_id) WHERE r.appointment_id IN (SELECT id FROM clean_jobs)');run('DELETE FROM repair_requests WHERE appointment_id IN (SELECT id FROM clean_jobs)');run('DELETE FROM appointments WHERE appointment_id IN (SELECT id FROM clean_jobs)');
// Reassign surviving fictional work orders, keeping four mechanics and their portraits.
run('UPDATE job_assignments j JOIN employees e ON e.employee_id=j.mechanic_id SET j.mechanic_id=CASE MOD(j.appointment_id,4) WHEN 0 THEN 2 WHEN 1 THEN 4 WHEN 2 THEN 17 ELSE 18 END WHERE e.user_id IN (15,16,17,18)');
foreach(['audit_logs'=>'actor_id','notification_reads'=>'user_id','employee_photos'=>'user_id'] as $t=>$col)run("DELETE FROM $t WHERE $col IN (SELECT id FROM clean_users)");
// Preserve fictional stock and operational history, with explicit attribution to a retained administrator.
$admins=rows("SELECT u.user_id FROM users u JOIN user_roles ur USING(user_id) JOIN roles r USING(role_id) WHERE r.role_name='admin' AND u.account_status='active' AND u.user_id NOT IN (SELECT id FROM clean_users) ORDER BY u.user_id");
if(!$admins)throw new Exception('No retained active administrator');
$admin=(int)$admins[0]['user_id'];
foreach(['stock_transactions'=>'actor_id','purchase_orders'=>'created_by','billing_invoices'=>'issued_by','billing_payments'=>'verified_by','job_assignments'=>'assigned_by','repair_evidence'=>'uploaded_by'] as $t=>$col){
 $n=$db->exec("UPDATE $t SET $col=$admin WHERE $col IN (SELECT id FROM clean_users)");
 echo "$t: $n historical actor references reassigned to administrator #$admin".PHP_EOL;
}
run('UPDATE job_applications SET employee_user_id=NULL WHERE employee_user_id IN (SELECT id FROM clean_users)');
// Unexpected references still abort and roll back.
run('DELETE FROM users WHERE user_id IN (SELECT id FROM clean_users)');
run("UPDATE users SET email=CONCAT(SUBSTRING_INDEX(email,'@',1),'@example.test') WHERE email LIKE '%@demo.autoline.test'");
run("UPDATE users SET full_name='Nurul Izzati' WHERE user_id=5 AND full_name='Test Inventory Officer'");
run("UPDATE employees SET employee_code=CONCAT('EMP-',LPAD(employee_id,3,'0')) WHERE employee_code LIKE 'DEMO-%'");
run("UPDATE vehicles SET plate_number=CONCAT('VQX ',LPAD(vehicle_id+3100,4,'0')) WHERE plate_number LIKE 'DEMO %'");
run("UPDATE billing_invoices i JOIN appointments a USING(appointment_id) JOIN vehicles v USING(vehicle_id) SET i.vehicle_label=CONCAT(v.brand,' ',v.model,' / ',v.plate_number) WHERE i.vehicle_label LIKE '%DEMO %'");
run("UPDATE branches SET branch_name='Autoline Service Centre',address='Selangor' WHERE branch_name='Autoline Demo Workshop'");
foreach(['customers'=>['address'],'branches'=>['address'],'suppliers'=>['name','contact'],'parts'=>['sku'],'contact_enquiries'=>['email'],'job_applications'=>['email'],'stock_transactions'=>['reason'],'repair_updates'=>['message'],'audit_logs'=>['action','target']] as $t=>$cols)foreach($cols as $col)run("UPDATE $t SET $col=REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($col,'@demo.autoline.test','@example.test'),' (fictional demo branch)',''),' (demo)',''),' (Demo)',''),'DEMO-','AL-'),'Demo ','') WHERE LOWER($col) LIKE '%demo%'");
run("UPDATE audit_logs SET action='assign' WHERE action='demo_assign'");
run('DELETE FROM notification_reads');
if((int)$db->query('SELECT COUNT(*) FROM customers')->fetchColumn()!==6)throw new Exception('Unexpected customer count');
if((int)$db->query("SELECT COUNT(*) FROM employees e JOIN user_roles ur USING(user_id) JOIN roles r USING(role_id) WHERE r.role_name='mechanic'")->fetchColumn()!==4)throw new Exception('Unexpected mechanic count');
$db->commit();echo "Cleanup complete. Six customers and four mechanics expected. Existing passwords unchanged; updated email addresses use example.test.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);}
