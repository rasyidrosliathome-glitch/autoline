<?php
require_once __DIR__.'/../includes/phase5.php';
require_once __DIR__.'/../includes/admin_ui.php';
$u=require_role('admin');$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();try{db()->beginTransaction();
if(($_POST['action']??'')==='create'){
$name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$pw=$_POST['password']??'';
p5need($name!==''&&strlen($name)<=120&&filter_var($email,FILTER_VALIDATE_EMAIL)&&strlen($email)<=150&&strlen($pw)>=12&&strlen($pw)<=72,'Enter valid name, email and password (12-72 bytes).');
p5run("INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,'driver')",[$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);$id=(int)db()->lastInsertId();
p5need(p5run("INSERT INTO user_roles(user_id,role_id) SELECT ?,role_id FROM roles WHERE role_name='driver'",[$id])===1,'Import driver SQL first.');
p5run("INSERT INTO employees(user_id,employee_code,job_title,hired_at) VALUES(?,?,'Tow truck driver',CURRENT_DATE)",[$id,'DRV-'.$id]);
}else{ $id=p5id('request');$driver=p5id('driver');
p5need((bool)p5rows('SELECT request_id FROM towing_requests WHERE request_id=? FOR UPDATE',[$id]),'Request not found.');
p5need((bool)p5rows("SELECT request_id FROM tow_dispatches WHERE request_id=? AND outcome='active' FOR UPDATE",[$id]),'Dispatch a truck first.');
p5need((bool)p5rows("SELECT u.user_id FROM users u JOIN user_roles ur ON ur.user_id=u.user_id JOIN roles r ON r.role_id=ur.role_id WHERE u.user_id=? AND u.account_status='active' AND r.role_name='driver' FOR UPDATE",[$driver]),'Driver unavailable.');
p5run('INSERT INTO tow_driver_jobs(request_id,driver_id,active_driver_id) VALUES(?,?,?)',[$id,$driver,$driver]);}
p5run('INSERT INTO audit_logs(actor_id,action,target) VALUES(?,?,?)',[$u['user_id'],'Driver '.$_POST['action'],'Record '.$id]);db()->commit();$_SESSION['p5flash']='Saved successfully.';go('admin/drivers.php');
}catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Unable to save. Email, request or driver may already be in use.';}}
$drivers=p5rows("SELECT u.*,j.request_id FROM users u JOIN user_roles ur ON ur.user_id=u.user_id JOIN roles r ON r.role_id=ur.role_id LEFT JOIN tow_driver_jobs j ON j.active_driver_id=u.user_id WHERE r.role_name='driver' ORDER BY u.full_name");
admin_ui($u,'drivers','Tow truck drivers');p5message($error);
?><section><h2>Create driver account</h2><form method="post" style="display:grid;gap:12px;max-width:600px"><?php p5token();?><label>Full name<input name="name" required maxlength="120"></label><label>Work email<input name="email" type="email" required></label><label>Temporary password<input name="password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><button name="action" value="create">Create driver</button></form></section><section><h2>Assign driver to dispatched truck</h2><?php foreach(p5rows("SELECT d.request_id,t.plate_number,b.branch_name FROM tow_dispatches d JOIN tow_trucks t ON t.truck_id=d.truck_id JOIN branches b ON b.branch_id=t.branch_id LEFT JOIN tow_driver_jobs j ON j.request_id=d.request_id WHERE d.outcome='active' AND j.request_id IS NULL") as $r):?><form method="post" style="margin:16px 0;display:grid;gap:8px"><?php p5token();?><input type="hidden" name="request" value="<?=$r['request_id']?>"><strong>TOW-<?=$r['request_id']?> · <?=h5($r['plate_number'].' / '.$r['branch_name'])?></strong><select name="driver" required><option value="">Select available driver</option><?php foreach($drivers as $d)if(!$d['request_id']&&$d['account_status']==='active'):?><option value="<?=$d['user_id']?>"><?=h5($d['full_name'])?></option><?php endif;?></select><button name="action" value="assign">Assign driver</button></form><?php endforeach;?></section><section><h2>Driver directory</h2><?php foreach($drivers as $d):?><p><strong><?=h5($d['full_name'])?></strong> · <?=h5($d['email'])?> · <?=h5($d['account_status'])?> · <?= $d['request_id']?'On duty: TOW-'.(int)$d['request_id']:'No active pickup'?></p><?php endforeach;?></section><?php p5end();
