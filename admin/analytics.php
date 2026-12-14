<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/phase5.php';
require_once __DIR__.'/management.php';
$u=require_role('admin');
$view=$_GET['view']??'analytics';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $p=db();
 try{
  p5need($view==='roles','Invalid action');
  $id=p5id('id'); $roles=$_POST['roles']??[];
  p5need(is_array($roles)&&count($roles)>0&&count($roles)<=2&&!array_diff($roles,['mechanic','inventory']),'Select valid staff roles.');
  $roles=array_values(array_unique($roles));
  $p->beginTransaction();
  $target=p5rows('SELECT u.user_id,u.role,em.employee_id FROM users u JOIN employees em ON em.user_id=u.user_id WHERE u.user_id=? FOR UPDATE',[$id])[0]??null;
  p5need($target!==null,'Employee not found.');
  $old=p5rows('SELECT r.role_name FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=?',[$id]);
  $old=array_column($old,'role_name');
  p5need(!in_array('admin',$old,true)&&!in_array('customer',$old,true)&&in_array($target['role'],['mechanic','inventory'],true),'Protected account.');
  if(!in_array('mechanic',$roles,true))p5need(!p5rows("SELECT ja.appointment_id FROM job_assignments ja JOIN appointments a ON a.appointment_id=ja.appointment_id WHERE ja.mechanic_id=? AND a.status IN ('pending','confirmed','in_progress')",[$target['employee_id']]),'Reassign active jobs before removing mechanic access.');
  p5run("DELETE ur FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=? AND r.role_name IN ('mechanic','inventory')",[$id]);
  foreach($roles as $r)p5need(p5run('INSERT INTO user_roles(user_id,role_id) SELECT ?,role_id FROM roles WHERE role_name=?',[$id,$r])===1,'Missing role.');
  p5run('UPDATE users SET role=? WHERE user_id=?',[in_array($target['role'],$roles,true)?$target['role']:$roles[0],$id]);
  audit7($u,'employee_roles','User '.$id.': '.implode(',',$roles));$p->commit();$_SESSION['p5flash']='Employee roles updated.';go('admin/analytics.php?view=roles');
 }catch(Throwable $ex){if($p->inTransaction())$p->rollBack();$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Unable to save roles.';error_log($ex->getMessage());}
}
if($view==='roles'){
 layout7($u,'roles','Employee roles.');p5message($error);
 echo '<section><p>Assign mechanic and inventory access to existing staff. Administrator and customer accounts are protected.</p></section>';
 foreach(p5rows("SELECT u.user_id,u.full_name,u.email,em.employee_code FROM users u JOIN employees em ON em.user_id=u.user_id WHERE u.role IN ('mechanic','inventory') AND NOT EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name IN ('admin','customer')) ORDER BY u.full_name") as $r){
 $roles=array_column(p5rows('SELECT r.role_name FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=?',[$r['user_id']]),'role_name');
 echo '<section><h2>'.h5($r['full_name']).'</h2><p>'.h5($r['email']).' | '.h5($r['employee_code']).'</p><form method="post">';p5token();echo '<input type="hidden" name="id" value="'.(int)$r['user_id'].'">';foreach(['mechanic','inventory'] as $role)echo '<label style="display:block;margin:12px 0"><input type="checkbox" name="roles[]" value="'.$role.'" '.(in_array($role,$roles,true)?'checked':'').'> '.ucfirst($role).'</label>';echo '<button>Save roles</button></form></section>';
 }p5end();exit;
}
function date85($v){return is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)&&checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4));}
$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');
if(!date85($from)||!date85($to)||$from>$to){http_response_code(400);exit('Invalid date range.');}
$end=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');$args=[$from,$end];
$reports=[
'appointments'=>["SELECT appointment_date,status,COUNT(*) total FROM appointments WHERE appointment_date>=? AND appointment_date<? GROUP BY appointment_date,status ORDER BY appointment_date",$args],
'revenue'=>["SELECT DATE(verified_at) payment_date, SUM(CASE WHEN method IN ('cash','counter_qr') THEN amount ELSE 0 END) counter_receipts, SUM(CASE WHEN method IN ('card_demo','bank_demo') THEN amount ELSE 0 END) simulated_receipts FROM billing_payments WHERE status='verified' AND verified_at>=? AND verified_at<? GROUP BY DATE(verified_at) ORDER BY payment_date",$args],
'mechanics'=>["SELECT u.full_name,COUNT(a.appointment_id) assigned,SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) completed FROM employees em JOIN users u ON u.user_id=em.user_id LEFT JOIN job_assignments ja ON ja.mechanic_id=em.employee_id LEFT JOIN appointments a ON a.appointment_id=ja.appointment_id AND a.appointment_date>=? AND a.appointment_date<? WHERE EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name='mechanic') OR ja.appointment_id IS NOT NULL GROUP BY em.employee_id,u.full_name ORDER BY completed DESC",$args],
'branches'=>["SELECT b.branch_name,COUNT(a.appointment_id) appointments,SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) completed FROM branches b LEFT JOIN appointments a ON a.branch_id=b.branch_id AND a.appointment_date>=? AND a.appointment_date<? GROUP BY b.branch_id,b.branch_name",$args],
'feedback'=>["SELECT rating,COUNT(*) reviews FROM service_feedback WHERE created_at>=? AND created_at<? GROUP BY rating ORDER BY rating DESC",$args],
'recruitment'=>["SELECT status,COUNT(*) applications,SUM(employee_user_id IS NOT NULL) onboarded FROM job_applications WHERE created_at>=? AND created_at<? GROUP BY status",$args],
'enquiries'=>["SELECT status,COUNT(*) enquiries FROM contact_enquiries WHERE created_at>=? AND created_at<? GROUP BY status",$args],
'inventory'=>["SELECT sku,name,stock,reorder_level,unit_cost,stock*unit_cost stock_value FROM parts ORDER BY stock_value DESC",[]],
'outstanding'=>["SELECT i.invoice_id,i.issued_at,i.total, GREATEST(0,i.total-COALESCE(p.paid,0)) outstanding FROM billing_invoices i LEFT JOIN (SELECT invoice_id,SUM(amount) paid FROM billing_payments WHERE status='verified' GROUP BY invoice_id) p ON p.invoice_id=i.invoice_id WHERE i.total>COALESCE(p.paid,0) ORDER BY i.issued_at",[]],
'customers'=>["SELECT COUNT(DISTINCT v.customer_id) active_customers,COUNT(a.appointment_id) appointments FROM appointments a JOIN vehicles v ON v.vehicle_id=a.vehicle_id WHERE a.appointment_date>=? AND a.appointment_date<?",$args]
];
if(isset($_GET['csv'])){$key=$_GET['csv'];if(!is_string($key)||!isset($reports[$key])){http_response_code(404);exit;} $rows=p5rows(...$reports[$key]);header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="autoline-'.$key.'.csv"');$f=fopen('php://output','w');if($rows){fputcsv($f,array_keys($rows[0]),',','"','');foreach($rows as $r)fputcsv($f,array_map(fn($v)=>preg_match('/^[\s]*[=+@\-]|^[\t\r\n]/',(string)$v)?"'".$v:$v,$r),',','"','');}exit;}
$data=[];foreach($reports as $key=>$query)$data[$key]=p5rows(...$query);
function sum85($rows,$key){return array_sum(array_column($rows,$key));}
function rm85($v){return 'RM '.number_format((float)$v,2);}
$reviews=sum85($data['feedback'],'reviews');$weighted=0;foreach($data['feedback'] as $r)$weighted+=$r['rating']*$r['reviews'];
layout7($u,'analytics','Executive intelligence.');
?>
<section><form method="get" class="form7"><label>From<input type="date" name="from" value="<?=h5($from)?>" required></label><label>To<input type="date" name="to" value="<?=h5($to)?>" required></label><button>Apply period</button></form><p class="muted">Appointments use scheduled dates; receipts use verification dates; feedback and applications use submission dates. Inventory and outstanding invoices are current snapshots.</p></section>
<div class="stats"><?php foreach(['Counter receipts (period)'=>rm85(sum85($data['revenue'],'counter_receipts')),'Simulated receipts (period)'=>rm85(sum85($data['revenue'],'simulated_receipts')),'Outstanding (current)'=>rm85(sum85($data['outstanding'],'outstanding')),'Stock valuation (current)'=>rm85(sum85($data['inventory'],'stock_value')),'Appointments (period)'=>sum85($data['appointments'],'total'),'Completed (scheduled in period)'=>sum85(array_filter($data['appointments'],fn($r)=>$r['status']==='completed'),'total'),'Average rating (period)'=>$reviews?number_format($weighted/$reviews,1).' / 5':'No reviews','Active customers (period)'=>$data['customers'][0]['active_customers'],'Applications (period)'=>sum85($data['recruitment'],'applications'),'Low stock (current)'=>count(array_filter($data['inventory'],fn($r)=>$r['stock']<=$r['reorder_level']))] as $label=>$value):?><article><small><?=h5($label)?></small><strong><?=h5($value)?></strong></article><?php endforeach;?></div>
<?php foreach($data as $key=>$rows):?><section><h2><?=h5(ucfirst($key))?><?=in_array($key,['inventory','outstanding'],true)?' (current snapshot)':''?></h2><a class="export7" href="?<?=h5(http_build_query(['from'=>$from,'to'=>$to,'csv'=>$key]))?>">Download CSV</a><?php if($key==='revenue'&&$rows): $max=max(1,...array_map(fn($r)=>(float)$r['counter_receipts']+(float)$r['simulated_receipts'],$rows)); foreach($rows as $r):?><div style="margin:12px 0"><small><?=h5($r['payment_date'])?> | Counter <?=h5(rm85($r['counter_receipts']))?> | Demo <?=h5(rm85($r['simulated_receipts']))?></small><div class="revenue-track" style="display:flex;height:12px;margin-top:5px"><span style="background:#e9bb77;width:<?=100*$r['counter_receipts']/$max?>%"></span><span style="background:#8294a5;width:<?=100*$r['simulated_receipts']/$max?>%"></span></div></div><?php endforeach;endif;table7($rows);?></section><?php endforeach;?><button onclick="window.print()">Print reports</button><?php p5end();
