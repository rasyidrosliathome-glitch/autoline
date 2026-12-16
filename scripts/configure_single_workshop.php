<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../config/database.php';
try {
$db=Database::connect();
function rows($sql,$args=[]){global $db;$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll();}
function run($sql,$args=[]){global $db;$q=$db->prepare($sql);$q->execute($args);}
if($db->query('SELECT DATABASE()')->fetchColumn()!=='autoline_db')throw new Exception('Wrong database');
$db->beginTransaction();
$b=rows('SELECT * FROM branches FOR UPDATE');$match=array_values(array_filter($b,fn($r)=>stripos($r['branch_name'],'Shah Alam')!==false));
if(count($match)!==1)throw new Exception('Expected exactly one Shah Alam workshop');
$id=(int)$match[0]['branch_id'];
$staff=rows("SELECT u.user_id,u.full_name,r.role_name FROM users u JOIN user_roles ur USING(user_id) JOIN roles r USING(role_id) WHERE u.account_status='active' AND r.role_name<>'customer' ORDER BY u.user_id FOR UPDATE");
$keep=[2=>['admin'],4=>['mechanic'],14=>['mechanic'],28=>['mechanic'],29=>['mechanic'],5=>['inventory'],19=>['inventory']];
$seen=[];foreach($staff as $s){$uid=(int)$s['user_id'];$role=$s['role_name'];$seen[$uid][]=$role;if(!isset($keep[$uid])&&$uid!==20)throw new Exception('Unexpected active employee: '.$s['full_name']);if($uid===20&&$role!=='inventory')throw new Exception('Unexpected role for inventory account #20');if(isset($keep[$uid])&&!in_array($role,$keep[$uid],true)&&!($uid===14&&$role==='inventory'))throw new Exception('Unexpected role for '.$s['full_name']);echo $s['full_name'].' / '.$role.' => '.($uid===20?'DEACTIVATE ACCOUNT':($uid===14&&$role==='inventory'?'REMOVE INVENTORY ROLE':'KEEP')).PHP_EOL;}
foreach($keep as $uid=>$roles)foreach($roles as $role)if(!in_array($role,$seen[$uid]??[],true))throw new Exception('Expected active role missing for user #'.$uid);
if((int)$db->query('SELECT COUNT(*) FROM customers')->fetchColumn()!==6)throw new Exception('Expected six customers; review current data first');
$open=rows("SELECT appointment_id,status,branch_id FROM appointments WHERE branch_id<>? AND status IN ('pending','confirmed','in_progress') FOR UPDATE",[$id]);
foreach($open as $a)echo 'Open appointment #'.$a['appointment_id'].' ('.$a['status'].') remains at historical location; review manually.'.PHP_EOL;
echo "Only Shah Alam remains active. No appointments, photos, stock or financial records deleted.\n";
if(($argv[1]??'')!=='APPLY-SINGLE'){ $db->rollBack();echo "Preview only. Back up first, then run APPLY-SINGLE.\n";exit;}
if($open)throw new Exception('Resolve open appointments at other workshops before applying. Do not silently relocate customers.');
run("UPDATE branches SET branch_status=CASE WHEN branch_id=? THEN 'active' ELSE 'inactive' END",[$id]);
run("UPDATE branches SET branch_name='Autoline Service Centre, Shah Alam' WHERE branch_id=?",[$id]);
run("DELETE ur FROM user_roles ur JOIN roles r USING(role_id) WHERE ur.user_id=14 AND r.role_name='inventory'");
run("UPDATE users SET role='mechanic' WHERE user_id=14");run("UPDATE employees SET job_title='Mechanic' WHERE user_id=14");
run("UPDATE users SET account_status='inactive' WHERE user_id=20");
$db->commit();echo "Single workshop configuration complete. Seven active staff, six customers.\n";
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);}
