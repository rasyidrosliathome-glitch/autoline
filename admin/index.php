<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/phase5.php';
require_once __DIR__.'/../includes/schedule.php';
$u=require_role('admin');$error=''; require_once __DIR__.'/management.php'; $page=$_GET['page']??'overview'; if($page!=='appointments'){admin_management($u,$page);exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$p=db();
 try{
  $p->beginTransaction();$id=p5id('appointment_id');$action=$_POST['action']??'';
  $a=p5rows('SELECT status FROM appointments WHERE appointment_id=? FOR UPDATE',[$id])[0]??null;
  p5need($a!==null,'Appointment not found.');
  if($action==='confirm'){
   p5need($a['status']==='pending','Only pending bookings can be confirmed.');
   p5run("UPDATE appointments SET status='confirmed' WHERE appointment_id=?",[$id]);
  }elseif($action==='assign'){
   p5need($a['status']==='confirmed','Confirm the appointment before assigning a mechanic.');
   $mid=p5id('mechanic_id');
   $m=p5rows(P5_MECHANICS." AND em.employee_id=? AND em.availability='available' FOR UPDATE",[$mid]);
   p5need(count($m)===1,'Select an active, available mechanic.');
   p5run('INSERT INTO job_assignments(appointment_id,mechanic_id,assigned_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE mechanic_id=VALUES(mechanic_id),assigned_by=VALUES(assigned_by),assigned_at=CURRENT_TIMESTAMP',[$id,$mid,$u['user_id']]);
  }else{throw new InvalidArgumentException('Unknown action.');}
  audit7($u,$action,'appointment '.$id);$p->commit();$_SESSION['p5flash']='Appointment updated successfully.';go('admin/index.php?page=appointments');
 }catch(Throwable $ex){if($p->inTransaction())$p->rollBack();$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Unable to save. Check the Phase 5 migration and server log.';if(!($ex instanceof InvalidArgumentException))error_log($ex->getMessage());}
}
$jobs=p5rows(P5_JOBS.' ORDER BY a.appointment_date DESC,a.appointment_id DESC');$mechanics=p5rows(P5_MECHANICS.' ORDER BY u.full_name');
$status=(string)($_GET['status']??'open');if(!in_array($status,['open','all','pending','confirmed','in_progress','completed','cancelled'],true))$status='open';
$q=trim(substr((string)($_GET['q']??''),0,150));$branch=(string)($_GET['branch']??'');$branches=array_unique(array_column($jobs,'branch_name'));sort($branches);
$filtered=array_values(array_filter($jobs,function($j)use($status,$q,$branch){return ($status==='all'||($status==='open'&&in_array($j['status'],['pending','confirmed','in_progress'],true))||$j['status']===$status)&&($branch===''||$j['branch_name']===$branch)&&($q===''||stripos(implode(' ',[$j['appointment_id'],$j['plate_number'],$j['brand'],$j['model'],$j['customer_name'],$j['service_name'],$j['mechanic_name']??'']),$q)!==false);}));
if($status==='open')usort($filtered,fn($a,$b)=>strcmp($a['appointment_date'],$b['appointment_date'])?:($a['appointment_id']<=>$b['appointment_id']));
$pages=max(1,(int)ceil(count($filtered)/8));$pg=max(1,min($pages,(int)($_GET['p']??1)));$visible=array_slice($filtered,($pg-1)*8,8);
layout7($u,'appointments','Workshop appointments.');p5message($error);
?>
<link rel="stylesheet" href="/autoline/assets/css/appointments-refined.css?v=1"><div class="appt-refined"><div class="stats"><?php foreach(['pending'=>'Pending requests','confirmed'=>'Confirmed bookings','in_progress'=>'In progress'] as $s=>$label):?><article><small><?=h5($label)?></small><strong><?=count(array_filter($jobs,fn($j)=>$j['status']===$s))?></strong></article><?php endforeach;?></div>
<section><details><summary>Mechanic roster (<?=count($mechanics)?>)</summary><?php if(!$mechanics):?><p class="muted">No active mechanics. Run scripts/create_mechanic.php in your terminal.</p><?php endif;?><div class="roster"><?php foreach($mechanics as $m):?><div><b><?=h5($m['full_name'])?></b><p><?=h5($m['employee_code'])?> · <?=h5($m['availability'])?></p></div><?php endforeach;?></div></details></section>
<section><h2>Appointment management</h2><form method="get" class="appt-filter"><input type="hidden" name="page" value="appointments"><label>Search<input name="q" value="<?=h5($q)?>" placeholder="Booking ID, plate, customer or service"></label><label>Status<select name="status"><?php foreach(['open'=>'Open bookings','all'=>'All bookings','pending'=>'Pending','confirmed'=>'Confirmed','in_progress'=>'In progress','completed'=>'Completed','cancelled'=>'Cancelled'] as $k=>$v):?><option value="<?=h5($k)?>" <?=$status===$k?'selected':''?>><?=h5($v)?></option><?php endforeach;?></select></label><label>Branch<select name="branch"><option value="">All branches</option><?php foreach($branches as $b):?><option <?=$branch===$b?'selected':''?>><?=h5($b)?></option><?php endforeach;?></select></label><button>Apply filters</button><a href="?page=appointments">Reset</a></form><p class="muted"><?=count($filtered)?> matching bookings / <?=count($jobs)?> total</p><?php if(!$visible):?><p>No matching appointments. Try another filter.</p><?php endif;?><?php foreach($visible as $j):?><article class="job"><div class="jobhead"><div><small>BOOKING #<?=h5($j['appointment_id'])?></small><h3><?=h5($j['service_name'])?></h3></div><?php p5status($j['status']);?></div><p><?=h5($j['brand'].' '.$j['model'].' · '.$j['plate_number'])?></p><p class="muted"><?=h5($j['customer_name'].' · '.$j['branch_name'].' · '.$j['appointment_date'].' · '.schedule_label($j['appointment_time']))?></p><p><?=h5($j['notes'])?></p><p>Mechanic: <?=h5($j['mechanic_name']??'Not assigned')?></p><?php if($j['status']==='pending'):?><form method="post"><?php p5token();?><input type="hidden" name="appointment_id" value="<?=h5($j['appointment_id'])?>"><button name="action" value="confirm">Confirm appointment</button></form><?php elseif($j['status']==='confirmed'):?><form method="post" class="assign"><?php p5token();?><input type="hidden" name="appointment_id" value="<?=h5($j['appointment_id'])?>"><label>Available mechanic<select name="mechanic_id" required><option value="">Select mechanic</option><?php foreach($mechanics as $m):if($m['availability']!=='available')continue;?><option value="<?=h5($m['employee_id'])?>" <?= (int)$m['employee_id']===(int)$j['mechanic_id']?'selected':'' ?>><?=h5($m['full_name'])?></option><?php endforeach;?></select></label><button name="action" value="assign"><?= $j['mechanic_id']?'Reassign mechanic':'Assign mechanic' ?></button></form><?php endif;?></article><?php endforeach;?><nav class="appt-pages" aria-label="Appointment pages"><?php if($pg>1):?><a href="?<?=h5(http_build_query(['page'=>'appointments','status'=>$status,'q'=>$q,'branch'=>$branch,'p'=>$pg-1]))?>">Previous</a><?php endif;?><span>Page <?=$pg?> of <?=$pages?></span><?php if($pg<$pages):?><a href="?<?=h5(http_build_query(['page'=>'appointments','status'=>$status,'q'=>$q,'branch'=>$branch,'p'=>$pg+1]))?>">Next</a><?php endif;?></nav></section></div><?php p5end();
