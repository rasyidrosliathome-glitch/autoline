<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/phase5.php';
$u=require_role('mechanic');$m=p5rows('SELECT * FROM employees WHERE user_id=?',[$u['user_id']])[0]??null;
if(!$m){http_response_code(403);exit('Employee profile missing. Contact administrator.');}
$jobs=p5rows(P5_JOBS.' WHERE ja.mechanic_id=? ORDER BY a.appointment_date,a.appointment_id',[$m['employee_id']]);
p5layout($u,'mechanic','Your workshop.');
?>
<div class="stats"><article><small>Assigned jobs</small><strong><?=count($jobs)?></strong></article><?php foreach(['confirmed'=>'Awaiting service','completed'=>'Completed'] as $s=>$label):?><article><small><?=h5($label)?></small><strong><?=count(array_filter($jobs,fn($j)=>$j['status']===$s))?></strong></article><?php endforeach;?></div><section><h2>My assigned jobs</h2><p class="muted">Employee <?=h5($m['employee_code'])?> · <?=h5($m['availability'])?></p><?php if(!$jobs):?><p>No jobs assigned yet. Your administrator will assign confirmed appointments.</p><?php endif;?><?php foreach($jobs as $j):?><article class="job"><div class="jobhead"><div><small>WORK ORDER #<?=h5($j['appointment_id'])?></small><h3><?=h5($j['service_name'])?></h3></div><?php p5status($j['status']);?></div><p><?=h5($j['brand'].' '.$j['model'].' · '.$j['plate_number'])?></p><p class="muted"><?=number_format((int)$j['mileage'])?> km · <?=h5($j['appointment_date'].' · '.$j['branch_name'])?></p><p>Customer: <?=h5($j['customer_name'])?></p><p>Notes: <?=h5($j['notes']?:'None')?></p></article><?php endforeach;?></section><p class="muted">Repair progress editing will be available in Phase 5.3.</p><?php p5end();
