<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/database.php';
function ask(string $label): string { echo $label; return trim((string)fgets(STDIN)); }
$name=ask('Full name: '); $email=strtolower(ask('Email: ')); $pass=ask('Password (visible while typing, use a private terminal): ');
if(!$name || strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150 || strlen($pass)<12 || strlen($pass)>72){exit("Invalid details. Password must be 12 to 72 bytes.\n");}
$p=Database::connect(); try{$p->beginTransaction(); $q=$p->prepare("INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,'inventory')");$q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);$id=$p->lastInsertId();$q=$p->prepare("INSERT INTO user_roles(user_id,role_id) SELECT ?,role_id FROM roles WHERE role_name='inventory'");$q->execute([$id]);if($q->rowCount()!==1)throw new RuntimeException('Missing inventory role');$q=$p->prepare("INSERT INTO employees(user_id,employee_code,job_title) VALUES(?,?,'Inventory Officer')");$q->execute([$id,'INV-'.$id]);$p->commit();echo "Inventory Officer created.\n";}catch(Throwable $e){if($p->inTransaction())$p->rollBack();fwrite(STDERR,"Inventory Officer creation failed: ".$e->getMessage()."\n");exit(1);}
