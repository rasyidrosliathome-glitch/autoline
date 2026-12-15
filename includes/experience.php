<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/tow_tracking.php';
function xrows($sql,$args=[]){$q=db()->prepare($sql);$q->execute($args);return $q->fetchAll();}
function xh($v){return e((string)$v);}
function xevents($u,$role){$id=$u['user_id'];$events=[];$add=function($key,$title,$detail,$url)use(&$events){$events[$key]=[$title,$detail,$url];};
if($role==='customer'){
foreach(xrows('SELECT a.appointment_id,a.status,v.plate_number FROM appointments a JOIN vehicles v USING(vehicle_id) JOIN customers c USING(customer_id) WHERE c.user_id=? ORDER BY a.appointment_id DESC LIMIT 100',[$id]) as $r)$add('appointment:'.$r['appointment_id'].':'.$r['status'],'Appointment '.$r['status'],$r['plate_number'].' · Booking #'.$r['appointment_id'],'/autoline/customer/index.php');
foreach(xrows('SELECT r.request_id,r.description,r.status FROM repair_requests r JOIN appointments a USING(appointment_id) JOIN vehicles v USING(vehicle_id) JOIN customers c USING(customer_id) WHERE c.user_id=? ORDER BY r.request_id DESC LIMIT 100',[$id]) as $r)$add('quote:'.$r['request_id'].':'.$r['status'],'Repair quotation '.$r['status'],$r['description'],'/autoline/customer/index.php');
foreach(xrows('SELECT i.invoice_id,i.total,p.payment_id,p.status FROM billing_invoices i LEFT JOIN appointments a ON a.appointment_id=i.appointment_id LEFT JOIN towing_requests tr ON tr.request_id=i.towing_request_id JOIN vehicles v ON v.vehicle_id=COALESCE(a.vehicle_id,tr.vehicle_id) JOIN customers c ON c.customer_id=v.customer_id LEFT JOIN billing_payments p ON p.invoice_id=i.invoice_id WHERE c.user_id=? ORDER BY i.invoice_id DESC,p.payment_id DESC LIMIT 100',[$id]) as $r){$add('invoice:'.$r['invoice_id'],'Invoice issued','RM '.$r['total'],'/autoline/customer/billing.php');if($r['payment_id'])$add('payment:'.$r['payment_id'].':'.$r['status'],'Payment '.$r['status'],'Invoice #'.$r['invoice_id'],'/autoline/customer/billing.php');}
}elseif($role==='mechanic'){
foreach(xrows('SELECT a.appointment_id,a.status,v.plate_number FROM job_assignments j JOIN employees em ON em.employee_id=j.mechanic_id JOIN appointments a USING(appointment_id) JOIN vehicles v USING(vehicle_id) WHERE em.user_id=? ORDER BY a.appointment_id DESC LIMIT 100',[$id]) as $r)$add('job:'.$r['appointment_id'].':'.$r['status'],'Assigned job · '.$r['status'],$r['plate_number'],'/autoline/mechanic/index.php');
foreach(xrows('SELECT r.request_id,r.description,r.status FROM repair_requests r JOIN job_assignments j USING(appointment_id) JOIN employees em ON em.employee_id=j.mechanic_id WHERE em.user_id=? AND r.status<>\'pending\' ORDER BY r.request_id DESC LIMIT 100',[$id]) as $r)$add('decision:'.$r['request_id'].':'.$r['status'],'Quotation '.$r['status'],$r['description'],'/autoline/mechanic/index.php');
}elseif($role==='inventory'){
foreach(xrows("SELECT l.audit_id,l.created_at,p.name,p.stock,u.full_name FROM audit_logs l JOIN parts p ON l.target=CONCAT('part:',p.part_id) JOIN users u ON u.user_id=l.actor_id WHERE l.action='stock_restock_alert' AND p.stock<p.reorder_level ORDER BY l.audit_id DESC LIMIT 100") as $r)$add('restock:'.$r['audit_id'],'Admin restock request',$r['name'].' · '.$r['stock'].' remaining · '.$r['full_name'].' · '.$r['created_at'],'/autoline/inventory/index.php?page=low');
foreach(xrows('SELECT part_id,name,stock FROM parts WHERE stock<reorder_level ORDER BY part_id LIMIT 100') as $r)$add('stock:'.$r['part_id'].':'.$r['stock'],'Low stock',$r['name'].' · '.$r['stock'].' remaining','/autoline/inventory/index.php');
foreach(xrows('SELECT order_id,status FROM purchase_orders ORDER BY order_id DESC LIMIT 100') as $r)$add('order:'.$r['order_id'].':'.$r['status'],'Purchase order '.$r['status'],'Order #'.$r['order_id'],'/autoline/inventory/index.php');
}elseif($role==='admin'){
foreach(xrows("SELECT appointment_id FROM appointments WHERE status='pending' ORDER BY appointment_id DESC LIMIT 100") as $r)$add('booking:'.$r['appointment_id'],'New booking','Appointment #'.$r['appointment_id'],'/autoline/admin/index.php?page=appointments');
foreach(xrows("SELECT payment_id FROM billing_payments WHERE status='pending' ORDER BY payment_id DESC LIMIT 100") as $r)$add('verify:'.$r['payment_id'],'Payment awaiting verification','Payment #'.$r['payment_id'],'/autoline/admin/billing.php');
foreach(['contact_enquiries'=>'Enquiry','job_applications'=>'Application'] as $table=>$label)foreach(xrows("SELECT id FROM $table WHERE status='new' ORDER BY id DESC LIMIT 100") as $r)$add($table.':'.$r['id'],'New '.$label,$label.' #'.$r['id'],'/autoline/admin/recruitment.php');
foreach(xrows('SELECT appointment_id,rating FROM service_feedback ORDER BY created_at DESC LIMIT 100') as $r)$add('feedback:'.$r['appointment_id'],'Customer feedback',$r['rating'].' / 5','/autoline/experience.php?role=admin');
}
if($role==='customer'){
 foreach(tow_tracking_rows((int)$id) as $r){$stage=tow_stage($r);$add('tow:'.$r['request_id'].':'.$stage,tow_label($stage),'TOW-'.$r['request_id'].' · '.$r['plate_number'],'/autoline/customer/towing.php#tow-'.(int)$r['request_id']);}
}elseif($role==='admin'){
 foreach(xrows("SELECT t.request_id,t.status,d.outcome,j.stage FROM towing_requests t LEFT JOIN tow_dispatches d ON d.request_id=t.request_id LEFT JOIN tow_driver_jobs j ON j.request_id=t.request_id ORDER BY t.request_id DESC LIMIT 100") as $r){$stage=tow_stage($r);$add('tow:'.$r['request_id'].':'.$stage,tow_label($stage),'TOW-'.$r['request_id'],'/autoline/admin/towing.php#tow-'.(int)$r['request_id']);}
}elseif($role==='driver'){
 foreach(xrows('SELECT j.request_id,j.stage,d.outcome FROM tow_driver_jobs j JOIN tow_dispatches d ON d.request_id=j.request_id WHERE j.driver_id=? ORDER BY j.request_id DESC LIMIT 100',[$id]) as $r){$stage=tow_stage($r);$add('tow:'.$r['request_id'].':'.$stage,tow_label($stage),'Pickup TOW-'.$r['request_id'],'/autoline/driver/index.php#tow-'.(int)$r['request_id']);}
}return $events;}
function xlink($u,$role){$events=xevents($u,$role);$read=array_column(xrows('SELECT event_key FROM notification_reads WHERE user_id=?',[$u['user_id']]),'event_key');$n=count(array_diff(array_keys($events),$read));return '<a href="/autoline/experience.php?role='.xh($role).'">&#128276; Notifications'.($n?' ('.$n.')':'').'</a>';}

function workspace_notification_header(array $u,string $role): void {
 echo '<div class="workspace-topbar"><span>Autoline / '.xh(ucfirst($role)).'</span><div class="workspace-topbar-actions">'.xlink($u,$role).'<span class="workspace-topbar-user">'.xh($u['full_name']).'</span></div></div>';
}
