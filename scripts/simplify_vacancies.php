<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../config/database.php';
try {
 $db=Database::connect();
 if($db->query('SELECT DATABASE()')->fetchColumn()!=='autoline_db')throw new RuntimeException('Wrong database');
 $db->beginTransaction();
 $rows=$db->query('SELECT * FROM vacancies ORDER BY id FOR UPDATE')->fetchAll();
 $before=(int)$db->query('SELECT COUNT(*) FROM job_applications')->fetchColumn();
 $apply=($argv[1]??'')==='APPLY-VACANCIES';
 foreach(['mechanic'=>'Mechanic','inventory'=>'Inventory Officer'] as $role=>$title){
  $group=array_values(array_filter($rows,fn($r)=>$r['role']===$role));
  if(!$group)throw new RuntimeException('Missing role: '.$role);
  $keep=$group[0];foreach($group as $r)if($r['title']===$title&&$r['location']==='Shah Alam'){$keep=$r;break;}
  $status=in_array('open',array_column($group,'status'),true)?'open':'closed';
  echo "$title: retain #{$keep['id']}, status $status\n";
  foreach($group as $r){if($r['id']===$keep['id'])continue;echo "  Move applications from #{$r['id']} and remove duplicate vacancy\n";if($apply){$db->prepare('UPDATE job_applications SET vacancy_id=? WHERE vacancy_id=?')->execute([$keep['id'],$r['id']]);$db->prepare('DELETE FROM vacancies WHERE id=?')->execute([$r['id']]);}}
  if($apply)$db->prepare('UPDATE vacancies SET title=?,location=?,status=? WHERE id=?')->execute([$title,'Shah Alam',$status,$keep['id']]);
 }
 if(!$apply){$db->rollBack();echo "Preview only. Applications: $before\n";exit;}
 if((int)$db->query('SELECT COUNT(*) FROM vacancies')->fetchColumn()!==2||(int)$db->query('SELECT COUNT(*) FROM job_applications')->fetchColumn()!==$before)throw new RuntimeException('Record count mismatch');
 $db->commit();echo "SUCCESS: Two vacancies; all $before applications retained.\n";
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);}
