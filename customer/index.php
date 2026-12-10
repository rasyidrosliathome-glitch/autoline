<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
$u=require_role('customer'); $pdo=db();
function rows(string $sql,array $args=[]): array { $q=db()->prepare($sql); $q->execute($args); return $q->fetchAll(); }
function run(string $sql,array $args=[]): int { $q=db()->prepare($sql); $q->execute($args); return $q->rowCount(); }
function h($v): string { return e((string)$v); }
function field(string $key): string { return trim(is_string($_POST[$key]??null)?$_POST[$key]:''); }
function need(bool $ok,string $msg): void { if(!$ok) throw new InvalidArgumentException($msg); }
$c=rows('SELECT * FROM customers WHERE user_id=?',[$u['user_id']])[0]??null;
if(!$c){http_response_code(403);exit('Customer profile missing. Contact administrator.');}
$cid=(int)$c['customer_id'];
$pages=['overview'=>'Overview','vehicles'=>'My Garage','book'=>'Book appointment','appointments'=>'My appointments','tracking'=>'Service tracking','quotes'=>'Repair quotations','history'=>'Service history','profile'=>'My profile'];
$page=$_GET['page']??'overview'; if(!is_string($page)||!isset($pages[$page])) $page='overview';
$error=''; $flash=$_SESSION['customer_flash']??''; unset($_SESSION['customer_flash']);
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $newPhoto=null; $oldPhoto=null;
 try {
  $action=field('action'); $id=(int)field('id');
  if($action==='vehicle'){
   $plate=strtoupper(field('plate')); $brand=field('brand'); $model=field('model'); $year=filter_var(field('year'),FILTER_VALIDATE_INT); $mileage=filter_var(field('mileage'),FILTER_VALIDATE_INT);
   need((bool)preg_match('/^[A-Z0-9 -]{2,20}$/D',$plate)&&strlen($brand)>0&&strlen($brand)<=80&&strlen($model)>0&&strlen($model)<=100,'Enter valid vehicle details.');
   need($year!==false&&$year>=1901&&$year<=(int)date('Y')+1&&$mileage!==false&&$mileage>=0&&$mileage<=4294967295,'Invalid year or mileage.');
   $existing=$id?rows('SELECT * FROM vehicles WHERE vehicle_id=? AND customer_id=?',[$id,$cid]):[]; need(!$id||count($existing)===1,'Vehicle not found.');
   $oldPhoto=$existing[0]['vehicle_photo']??null; $photo=$oldPhoto;
   $f=$_FILES['photo']??null;
   if($f&&$f['error']!==UPLOAD_ERR_NO_FILE){
    need($f['error']===UPLOAD_ERR_OK&&$f['size']<=5*1024*1024,'Photo must be at most 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    need($ext!==null&&@getimagesize($f['tmp_name'])!==false,'Choose a valid JPG, PNG or WebP image.');
    $dir=__DIR__.'/../uploads/vehicles'; if(!is_dir($dir)&&!mkdir($dir,0750,true)) throw new RuntimeException('Upload folder unavailable');
    $photo=bin2hex(random_bytes(24)).'.'.$ext; $newPhoto=$dir.'/'.$photo; need(move_uploaded_file($f['tmp_name'],$newPhoto),'Could not save photo.');
   }
   if($id) run('UPDATE vehicles SET plate_number=?,brand=?,model=?,manufacture_year=?,mileage=?,vehicle_photo=? WHERE vehicle_id=? AND customer_id=?',[$plate,$brand,$model,$year,$mileage,$photo,$id,$cid]);
   else run('INSERT INTO vehicles(customer_id,plate_number,brand,model,manufacture_year,mileage,vehicle_photo) VALUES(?,?,?,?,?,?,?)',[$cid,$plate,$brand,$model,$year,$mileage,$photo]);
   $newPhoto=null; if($oldPhoto&&$photo!==$oldPhoto&&preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$oldPhoto)) @unlink(__DIR__.'/../uploads/vehicles/'.$oldPhoto);
   $page='vehicles';
  }elseif($action==='book'){
   $v=(int)field('vehicle');$b=(int)field('branch');$s=(int)field('service');$date=field('date');$notes=field('notes');
   $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date); need($d&&$d->format('Y-m-d')===$date&&$date>=date('Y-m-d')&&strlen($notes)<=1000,'Choose a valid appointment date and notes.');
   need((bool)rows('SELECT vehicle_id FROM vehicles WHERE vehicle_id=? AND customer_id=?',[$v,$cid]),'Invalid vehicle.');
   need((bool)rows("SELECT branch_id FROM branches WHERE branch_id=? AND branch_status='active'",[$b]),'Invalid workshop.');
   need((bool)rows('SELECT service_id FROM service_categories WHERE service_id=? AND active=1',[$s]),'Invalid service.');
   run('INSERT INTO appointments(vehicle_id,branch_id,service_id,appointment_date,notes) VALUES(?,?,?,?,?)',[$v,$b,$s,$date,$notes]);$page='appointments';
  }elseif($action==='cancel'){
   need(run("UPDATE appointments a JOIN vehicles v ON v.vehicle_id=a.vehicle_id SET a.status='cancelled' WHERE a.appointment_id=? AND v.customer_id=? AND a.status='pending'",[$id,$cid])===1,'Only your pending appointments can be cancelled.');$page='appointments';
  }elseif($action==='quote'){
   $decision=field('decision');need(in_array($decision,['approved','rejected'],true),'Invalid decision.');
   need(run("UPDATE repair_requests r JOIN appointments a ON a.appointment_id=r.appointment_id JOIN vehicles v ON v.vehicle_id=a.vehicle_id SET r.status=?,r.decided_at=NOW() WHERE r.request_id=? AND v.customer_id=? AND r.status='pending' AND a.status IN ('confirmed','in_progress')",[$decision,$id,$cid])===1,'Quotation is no longer available.');$page='quotes';
  }elseif($action==='profile'){
   $name=field('name');$phone=field('phone');$address=field('address');need(strlen($name)>0&&strlen($name)<=120&&strlen($phone)<=30&&strlen($address)<=2000,'Invalid profile details.');
   $pdo->beginTransaction();run('UPDATE users SET full_name=? WHERE user_id=?',[$name,$u['user_id']]);run('UPDATE customers SET phone=?,address=? WHERE customer_id=?',[$phone,$address,$cid]);$pdo->commit();$page='profile';
  }else throw new InvalidArgumentException('Unknown action.');
  $_SESSION['customer_flash']='Changes saved successfully.';go('customer/index.php?page='.$page);
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();if($newPhoto&&is_file($newPhoto))unlink($newPhoto);$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Unable to save. Check for duplicate plate numbers or database errors.';if(!($ex instanceof InvalidArgumentException))error_log($ex->getMessage());}
}
$vehicles=rows('SELECT * FROM vehicles WHERE customer_id=? ORDER BY vehicle_id DESC',[$cid]);
$appointments=rows('SELECT a.*,v.plate_number,s.service_name,b.branch_name FROM appointments a JOIN vehicles v ON v.vehicle_id=a.vehicle_id JOIN service_categories s ON s.service_id=a.service_id JOIN branches b ON b.branch_id=a.branch_id WHERE v.customer_id=? ORDER BY a.appointment_date DESC,a.appointment_id DESC',[$cid]);
$quotes=rows('SELECT r.*,v.plate_number,a.status AS appointment_status FROM repair_requests r JOIN appointments a ON a.appointment_id=r.appointment_id JOIN vehicles v ON v.vehicle_id=a.vehicle_id WHERE v.customer_id=? ORDER BY r.request_id DESC',[$cid]);
function token(): void {echo '<input type="hidden" name="csrf" value="'.h(csrf()).'">';}
function status($s): string{return h(ucwords(str_replace('_',' ',$s)));}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($pages[$page])?> | Autoline</title><link rel="stylesheet" href="/autoline/assets/css/customer.css"></head><body><aside><a class="brand" href="index.php"><b>A</b> AUTOLINE</a><small>CUSTOMER WORKSPACE</small><?php foreach($pages as $key=>$label):?><a class="<?= $key===$page?'active':'' ?>" href="?page=<?=h($key)?>"><?=h($label)?></a><?php endforeach;?><a href="/autoline/auth/portal.php">Switch portal</a><form method="post" action="/autoline/auth/logout.php"><?php token();?><button>Sign out</button></form></aside><main><header><small>WORKSPACE / <?=h(strtoupper($pages[$page]))?></small><h1><?=h($pages[$page])?></h1><p>Welcome, <?=h($u['full_name'])?>.</p></header><?php if($error):?><p class="error"><?=h($error)?></p><?php endif;?><?php if($flash):?><p class="success"><?=h($flash)?></p><?php endif;?>
<?php if($page==='overview'):?><div class="grid"><?php foreach(['Registered vehicles'=>count($vehicles),'Active bookings'=>count(array_filter($appointments,fn($a)=>in_array($a['status'],['pending','confirmed','in_progress']))),'Completed services'=>count(array_filter($appointments,fn($a)=>$a['status']==='completed')),'Pending quotations'=>count(array_filter($quotes,fn($r)=>$r['status']==='pending'))] as $label=>$n):?><article><small><?=h($label)?></small><h2><?=$n?></h2></article><?php endforeach;?></div><article><h2>Your next journey</h2><p>Register a vehicle and request your next service.</p><a class="btn" href="?page=book">Book appointment</a></article>
<?php elseif($page==='vehicles'):
$edit=null; foreach($vehicles as $v){if((int)$v['vehicle_id']===(int)($_GET['edit']??0))$edit=$v;}
$showForm=$edit!==null||isset($_GET['add'])||($error!==''&&field('action')==='vehicle');
?>
<div class="garage-toolbar"><div><span class="garage-kicker">YOUR VEHICLE COLLECTION</span><h2><?=count($vehicles)?> registered <?=count($vehicles)===1?'vehicle':'vehicles'?></h2><p>Manage your cars and keep their details up to date.</p></div><a class="btn" href="?page=vehicles&amp;add=1#vehicle-form">+ Add vehicle</a></div>
<div class="garage-grid">
<?php foreach($vehicles as $v):?>
<article class="garage-card"><div class="garage-photo"><?php if($v['vehicle_photo']):?><img src="photo.php?id=<?=h($v['vehicle_id'])?>" alt="<?=h($v['brand'].' '.$v['model'])?>"><?php else:?><svg viewBox="0 0 120 70" width="100" fill="none" stroke="currentColor" stroke-width="3"><path d="M15 45l8-20h74l8 20v15H15z M30 25l9-15h42l9 15 M15 45h90 M25 51h12 M83 51h12"/><circle cx="30" cy="60" r="6"/><circle cx="90" cy="60" r="6"/></svg><span>No photo uploaded</span><?php endif;?></div><div class="garage-details"><span class="garage-kicker">REGISTERED VEHICLE</span><h2><?=h($v['brand'].' '.$v['model'])?></h2><span class="garage-plate"><?=h($v['plate_number'])?></span><div class="garage-specs"><div><small>MODEL YEAR</small><strong><?=h($v['manufacture_year'])?></strong></div><div><small>MILEAGE</small><strong><?=number_format((int)$v['mileage'])?> km</strong></div></div><a class="garage-edit" href="?page=vehicles&amp;edit=<?=h($v['vehicle_id'])?>#vehicle-form">Edit vehicle <span aria-hidden="true">↗</span></a></div></article>
<?php endforeach;?>
<a class="garage-add" href="?page=vehicles&amp;add=1#vehicle-form"><span class="garage-plus">+</span><strong>Add a vehicle</strong><span>Register another car in your garage.</span></a>
</div>
<?php if($showForm):?><article class="garage-form" id="vehicle-form"><div class="garage-toolbar"><div><span class="garage-kicker">VEHICLE DETAILS</span><h2><?=$edit?'Edit vehicle':'Register vehicle'?></h2></div><a class="garage-edit" href="?page=vehicles">Cancel</a></div><form method="post" enctype="multipart/form-data"><?php token();?><input type="hidden" name="action" value="vehicle"><input type="hidden" name="id" value="<?=h($edit['vehicle_id']??0)?>"><div class="garage-fields"><?php foreach(['plate'=>'Plate number','brand'=>'Brand','model'=>'Model','year'=>'Manufacture year','mileage'=>'Mileage (km)'] as $k=>$label): $col=['plate'=>'plate_number','year'=>'manufacture_year'][$k]??$k;?><label><?=h($label)?><input required name="<?=h($k)?>" value="<?=h($error!==''&&field('action')==='vehicle'?field($k):($edit[$col]??''))?>"></label><?php endforeach;?><label>Vehicle photo (optional, max 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label></div><button>Save vehicle</button></form></article><?php endif;?>
<?php elseif($page==='book'):?><article><h2>Request a service</h2><?php if(!$vehicles):?><p>Please <a href="?page=vehicles">register a vehicle</a> first.</p><?php else:?><form method="post"><?php token();?><input type="hidden" name="action" value="book"><label>Vehicle<select name="vehicle" required><?php foreach($vehicles as $v):?><option value="<?=h($v['vehicle_id'])?>"><?=h($v['plate_number'].' '.$v['model'])?></option><?php endforeach;?></select></label><label>Workshop<select name="branch" required><?php foreach(rows("SELECT * FROM branches WHERE branch_status='active'") as $b):?><option value="<?=h($b['branch_id'])?>"><?=h($b['branch_name'])?></option><?php endforeach;?></select></label><label>Service<select name="service" required><?php foreach(rows('SELECT * FROM service_categories WHERE active=1') as $s):?><option value="<?=h($s['service_id'])?>"><?=h($s['service_name'])?></option><?php endforeach;?></select></label><label>Preferred date<input type="date" name="date" min="<?=date('Y-m-d')?>" required></label><label>Additional notes<textarea name="notes" maxlength="1000"></textarea></label><button>Request appointment</button></form><?php endif;?></article>
<?php elseif(in_array($page,['appointments','tracking','history'])): $shown=0;foreach($appointments as $a):if($page==='history'&&$a['status']!=='completed')continue;if($page==='tracking'&&$a['status']==='cancelled')continue;$shown++;?><article><small>BOOKING #<?=h($a['appointment_id'])?></small><h2><?=h($a['service_name'])?></h2><p><?=h($a['plate_number'].' · '.$a['branch_name'].' · '.$a['appointment_date'])?></p><span class="pill"><?=status($a['status'])?></span><p><?=h($a['notes'])?></p><?php if($page==='appointments'&&$a['status']==='pending'):?><form method="post"><?php token();?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?=h($a['appointment_id'])?>"><button class="secondary">Cancel request</button></form><?php endif;if($page!=='appointments'): $updates=rows('SELECT * FROM repair_updates WHERE appointment_id=? ORDER BY update_id DESC',[$a['appointment_id']]);if(!$updates):?><p>No repair updates yet.</p><?php endif;foreach($updates as $r):?><div class="update"><strong><?=h($r['task_name'])?> · <?=status($r['status'])?></strong><p><?=h($r['message'])?></p><small><?=h($r['created_at'])?></small></div><?php endforeach;endif;?></article><?php endforeach;if(!$shown):?><article>No records yet.</article><?php endif;?>
<?php elseif($page==='quotes'):if(!$quotes):?><article>No quotations yet. Additional repair requests will appear here.</article><?php endif;foreach($quotes as $r):?><article><small><?=h($r['plate_number'])?> · Booking #<?=h($r['appointment_id'])?></small><h2><?=h($r['description'])?></h2><p>RM <?=number_format((float)$r['price'],2)?> · <?=status($r['status'])?></p><?php if($r['status']==='pending'&&in_array($r['appointment_status'],['confirmed','in_progress'])):?><form method="post"><?php token();?><input type="hidden" name="action" value="quote"><input type="hidden" name="id" value="<?=h($r['request_id'])?>"><button name="decision" value="approved">Approve</button> <button class="secondary" name="decision" value="rejected">Reject</button></form><?php endif;?></article><?php endforeach;?>
<?php elseif($page==='profile'):?><article><form method="post"><?php token();?><input type="hidden" name="action" value="profile"><label>Full name<input name="name" required maxlength="120" value="<?=h($u['full_name'])?>"></label><label>Email<input value="<?=h($u['email'])?>" disabled></label><label>Phone<input name="phone" maxlength="30" value="<?=h($c['phone'])?>"></label><label>Address<textarea name="address" maxlength="2000"><?=h($c['address'])?></textarea></label><button>Save profile</button></form></article><?php endif;?></main></body></html>
