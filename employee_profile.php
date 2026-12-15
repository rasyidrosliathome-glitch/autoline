<?php
require_once __DIR__.'/includes/phase5.php';require_once __DIR__.'/includes/employee_photos.php';
$u=current_user();if(!$u)go('auth/login.php');$admin=in_array('admin',$u['roles'],true);$id=$admin?(int)($_GET['id']??$u['user_id']):(int)$u['user_id'];
if($admin)go('admin/employee_directory.php?id='.$id);
$d=p5rows('SELECT u.user_id,u.full_name,u.email,e.employee_code,e.job_title FROM users u JOIN employees e ON e.user_id=u.user_id WHERE u.user_id=?',[$id])[0]??null;if(!$d){http_response_code(403);exit('Employee access only.');}$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();try{ep_save($id);$_SESSION['p5flash']='Profile photo saved.';go('employee_profile.php?id='.$id);}catch(Throwable $e){$error=$e instanceof InvalidArgumentException?$e->getMessage():'Unable to save photo.';}}
$role=$admin?'admin':(array_values(array_intersect($u['roles'],['driver','mechanic','inventory']))[0]??'mechanic');p5layout($u,$role,'Employee profile photo');p5message($error);?>
<link rel="stylesheet" href="/autoline/assets/css/employee-photos.css"><section class="ep"><div class="ep-person"><?=ep_avatar($d)?><div><h2><?=h5($d['full_name'])?></h2><p><?=h5($d['employee_code'].' · '.$d['job_title'])?></p></div></div><form method="post" enctype="multipart/form-data"><?php p5token();?><label>Profile photograph<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><p>JPG, PNG or WebP, maximum 5 MB.</p><button>Save photograph</button></form><p><a href="/autoline/auth/portal.php">Return to workspace</a></p></section><?php p5end();
