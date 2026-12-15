<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';
$db=Database::connect();
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
$staff=[['Muhammad Aiman Hakimi','aiman'],['Farhan Zulkifli','farhan'],['Darren Tan','darren']];
try{
$db->beginTransaction();
$rows=q("SELECT u.user_id,u.full_name FROM users u JOIN employees e ON e.user_id=u.user_id WHERE u.full_name IN ('Test Mechanic','Muhammad Aiman Hakimi') AND u.role='mechanic' AND EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name='mechanic') FOR UPDATE")->fetchAll();
if(count($rows)!==1)throw new RuntimeException('Expected exactly one Test Mechanic or renamed account. No changes made.');
$id=$rows[0]['user_id'];
if($rows[0]['full_name']==='Test Mechanic')q('UPDATE users SET full_name=? WHERE user_id=?',[$staff[0][0],$id]);
$credentials=[];
foreach($staff as $i=>[$name,$slug]){
 if($i){$email=$slug.'@demo.autoline.test';$existing=q('SELECT user_id,full_name,role FROM users WHERE email=? FOR UPDATE',[$email])->fetch();if($existing){if($existing['full_name']!==$name||$existing['role']!=='mechanic'||!q('SELECT employee_id FROM employees WHERE user_id=?',[$existing['user_id']])->fetch())throw new RuntimeException('Email conflict: '.$email);$id=$existing['user_id'];}else{$pw=bin2hex(random_bytes(12));q("INSERT INTO users(full_name,email,password_hash,role,account_status) VALUES(?,?,?,'mechanic','active')",[$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);$id=$db->lastInsertId();q("INSERT INTO employees(user_id,employee_code,job_title,availability,hired_at) VALUES(?,?,'Mechanic','available',CURRENT_DATE)",[$id,'EMP-'.$id]);if(q("INSERT INTO user_roles(user_id,role_id) SELECT ?,role_id FROM roles WHERE role_name='mechanic'",[$id])->rowCount()!==1)throw new RuntimeException('Mechanic role missing');$credentials[]=$email.' : '.$pw;}}
 $photo=file_get_contents(__DIR__.'/mechanic-portraits/'.$slug.'.webp');if(!$photo)throw new RuntimeException('Missing portrait');q('INSERT INTO employee_photos(user_id,mime,photo) VALUES(?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),photo=VALUES(photo)',[$id,'image/webp',$photo]);
}
$db->commit();echo "Mechanic update complete. Save new account credentials securely:\n".implode("\n",$credentials)."\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();fwrite(STDERR,$e->getMessage()."\n");exit(1);}
