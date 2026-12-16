<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../config/database.php';
try{
 $db=Database::connect();
 if($db->query('SELECT DATABASE()')->fetchColumn()!=='autoline_db')throw new Exception('Wrong database');
 $db->beginTransaction();
 $branches=$db->query('SELECT * FROM branches ORDER BY branch_id FOR UPDATE')->fetchAll();
 $target=array_values(array_filter($branches,fn($b)=>(int)$b['branch_id']===3 && stripos($b['branch_name'],'Shah Alam')!==false));
 if(count($target)!==1)throw new Exception('Expected Shah Alam branch #3');
 $refs=$db->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME='branches'")->fetchAll();
 foreach($refs as $r)if(!in_array($r['TABLE_NAME'],['appointments','workshop_closures'],true)||$r['COLUMN_NAME']!=='branch_id')throw new Exception('Unexpected branch dependency');
 $jobs=$db->query('SELECT appointment_id,branch_id,appointment_date,appointment_time,status FROM appointments FOR UPDATE')->fetchAll();
 $closures=$db->query('SELECT * FROM workshop_closures FOR UPDATE')->fetchAll();
 $slots=[];$openDates=[];$move=0;
 foreach($jobs as $j){if((int)$j['branch_id']!==3)$move++;if(in_array($j['status'],['pending','confirmed','in_progress'],true))$openDates[$j['appointment_date']]=true;if($j['status']!=='cancelled'&&$j['appointment_time']!==null){$k=$j['appointment_date'].' '.$j['appointment_time'];$slots[$k]=($slots[$k]??0)+1;}}
 foreach($slots as $k=>$n)if($n>4 && substr($k,0,10)>=date('Y-m-d'))throw new Exception('Merged capacity exceeds four at '.$k.'; resolve first');
 $merged=[];foreach($closures as $c){$d=$c['closure_date'];if(isset($openDates[$d]))throw new Exception('Closure conflicts with unfinished appointment on '.$d);$merged[$d][]=$c['reason'];}
 foreach($merged as $d=>$reasons)if(strlen(implode(' / ',array_unique($reasons)))>255)throw new Exception('Combined closure reason too long on '.$d);
 echo 'Appointments to relocate: '.$move.PHP_EOL.'Branches to delete: '.(count($branches)-1).PHP_EOL.'Closure dates to preserve: '.count($merged).PHP_EOL;
 if(($argv[1]??'')!=='APPLY-SHAH-ALAM'){$db->rollBack();echo "Preview only. No records changed.\n";exit;}
 $db->exec('UPDATE appointments SET branch_id=3 WHERE branch_id<>3');
 $db->exec('DELETE FROM workshop_closures');$q=$db->prepare('INSERT INTO workshop_closures(branch_id,closure_date,reason) VALUES(3,?,?)');foreach($merged as $d=>$reasons)$q->execute([$d,implode(' / ',array_unique($reasons))]);
 $db->exec('DELETE FROM branches WHERE branch_id<>3');
 $db->exec("UPDATE branches SET branch_status='active',branch_name='Autoline Service Centre, Shah Alam' WHERE branch_id=3");
 $db->exec("UPDATE appointments SET notes='' WHERE notes REGEXP '^Phase 9[.]6 demo towing TOW-[0-9]+$'");
 if((int)$db->query('SELECT COUNT(*) FROM branches')->fetchColumn()!==1||(int)$db->query('SELECT COUNT(*) FROM appointments')->fetchColumn()!==count($jobs))throw new Exception('Verification failed');
 $db->commit();echo "SUCCESS: One workshop. All appointments retained.\n";
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);}
