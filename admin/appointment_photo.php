<?php
require_once __DIR__.'/../includes/phase5.php';
require_role('admin');
$r=p5rows('SELECT vehicle_photo FROM vehicles WHERE vehicle_id=?',[(int)($_GET['id']??0)])[0]??[];
$name=$r['vehicle_photo']??'';
if(!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$name)){http_response_code(404);exit;}
$path=__DIR__.'/../uploads/vehicles/'.$name;
if(!is_file($path)){http_response_code(404);exit;}
header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($path));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');readfile($path);
