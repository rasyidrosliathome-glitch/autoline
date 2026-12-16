<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/database.php';
$apply = ($argv[1] ?? '') === 'APPLY-OPTIMIZATION';
$plan = [
 ['appointments','idx_al_arrival',['branch_id','appointment_date','appointment_time','status']],
 ['appointments','idx_al_date_status',['appointment_date','status']],
 ['billing_invoices','idx_al_invoice_date',['issued_at']],
 ['billing_payments','idx_al_verified_date',['status','verified_at']],
 ['job_parts','idx_al_usage_date',['created_at']],
 ['repair_tasks','idx_al_task_status',['appointment_id','status']],
 ['repair_requests','idx_al_request_status',['appointment_id','status']],
];
try {
 $db=Database::connect();
 if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'autoline_db') throw new RuntimeException('Unexpected database name.');
 $q=$db->prepare('SELECT INDEX_NAME,COLUMN_NAME,SUB_PART,IS_VISIBLE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY INDEX_NAME,SEQ_IN_INDEX');
 $c=$db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
 $pending=[];
 foreach ($plan as [$table,$name,$cols]) {
  $c->execute([$table]); if(array_diff($cols,$c->fetchAll(PDO::FETCH_COLUMN))) throw new RuntimeException('Missing columns in '.$table);
  $q->execute([$table]); $indexes=[];
  foreach($q->fetchAll() as $r) $indexes[$r['INDEX_NAME']][]=($r['SUB_PART']===null && $r['IS_VISIBLE']==='YES')?$r['COLUMN_NAME']:null;
  $covered=false; foreach($indexes as $existing) if(array_slice($existing,0,count($cols))===$cols) $covered=true;
  if($covered){echo "SKIP $table: equivalent index exists\n";continue;}
  if(isset($indexes[$name])) throw new RuntimeException('Index name conflict: '.$name);
  $pending[]=[$table,$name,$cols]; echo "PLAN $table.$name (".implode(', ',$cols).")\n";
 }
 if(!$apply){echo "Preview only. No changes.\n";exit;}
 foreach($pending as [$table,$name,$cols]) {
  $db->exec('ALTER TABLE `'.$table.'` ADD INDEX `'.$name.'` (`'.implode('`,`',$cols).'`)'); echo "ADDED $table.$name\n";
 }
 echo "SUCCESS: Index optimization complete.\n";
} catch(Throwable $e){fwrite(STDERR,'STOP: '.$e->getMessage()."\nAny previously added indexes remain; rerun preview.\n");exit(1);}
