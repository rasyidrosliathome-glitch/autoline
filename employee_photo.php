<?php
require_once __DIR__.'/includes/phase5.php';
$u=current_user();$id=(int)($_GET['id']??0);if(!$u||(!in_array('admin',$u['roles'],true)&&$id!=(int)$u['user_id'])){http_response_code(403);exit;}
$r=p5rows('SELECT mime,photo FROM employee_photos WHERE user_id=?',[$id])[0]??null;if(!$r){http_response_code(404);exit;}header('Content-Type: '.$r['mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');echo $r['photo'];
