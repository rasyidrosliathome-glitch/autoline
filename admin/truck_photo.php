<?php
require_once __DIR__.'/../includes/phase5.php';
require_role('admin');
$r=p5rows('SELECT mime,photo FROM tow_truck_photos WHERE truck_id=?',[(int)($_GET['id']??0)])[0]??null;
if(!$r){http_response_code(404);exit;}
header('Content-Type: '.$r['mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');echo $r['photo'];
