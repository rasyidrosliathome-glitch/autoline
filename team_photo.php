<?php
require_once __DIR__.'/config/database.php';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(404);exit;}
try {
 $q=Database::connect()->prepare("SELECT p.mime,p.photo FROM employee_photos p JOIN employees em ON em.user_id=p.user_id JOIN users u ON u.user_id=em.user_id WHERE p.user_id=? AND u.account_status='active' AND EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name IN ('mechanic','inventory','driver')) AND NOT EXISTS(SELECT 1 FROM user_roles ar JOIN roles rr ON rr.role_id=ar.role_id WHERE ar.user_id=u.user_id AND rr.role_name='admin')");
 $q->execute([$id]);$photo=$q->fetch();
 if(!$photo||!in_array($photo['mime'],['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
 header('Content-Type: '.$photo['mime']);echo $photo['photo'];
} catch(Throwable $ex){error_log('Team photo: '.$ex->getMessage());http_response_code(404);}
