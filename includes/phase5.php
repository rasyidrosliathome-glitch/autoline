<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
function p5rows(string $sql,array $args=[]): array { $q=db()->prepare($sql);$q->execute($args);return $q->fetchAll(); }
function p5run(string $sql,array $args=[]): int { $q=db()->prepare($sql);$q->execute($args);return $q->rowCount(); }
function h5($v): string {return e((string)$v);}
function p5need(bool $ok,string $message): void {if(!$ok)throw new InvalidArgumentException($message);}
function p5token(): void {echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function p5id(string $key): int {return (int)($_POST[$key]??0);}
function p5layout(array $u,string $role,string $title): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h5($title)?> | Autoline</title><link rel="stylesheet" href="/autoline/assets/css/phase5.css?v=1"></head><body><div class="p5-shell"><aside><a class="logo" href="/autoline/"><b>A</b> AUTOLINE</a><small><?=h5(strtoupper($role))?> WORKSPACE</small><a class="active" href="index.php"><?= $role==='admin'?'Appointments & assignments':'My assigned jobs' ?></a><?php require_once __DIR__.'/experience.php'; echo xlink($u,$role); if(in_array($role,['mechanic','inventory','admin'],true)) echo '<a href="/autoline/workshop.php?role='.h5($role).'">'.($role==='inventory'?'Photo catalogue':'Digital inspections').'</a>'; ?><?php require_once __DIR__.'/portal_switch.php'; echo portal_switch($u,$role); ?><form method="post" action="/autoline/auth/logout.php"><?php p5token();?><button>Sign out</button></form></aside><main><div class="eyebrow">WORKSPACE / <?=h5(strtoupper($role))?></div><h1><?=h5($title)?></h1><p class="muted">Welcome, <?=h5($u['full_name'])?>.</p><?php }
function p5end(): void {echo '</main></div></body></html>';}
function p5status(string $s): void {echo '<span class="status '.h5($s).'">'.h5(ucfirst(str_replace('_',' ',$s))).'</span>';}
function p5message(string $error): void {if($error!=='')echo '<p class="notice error" role="alert">'.h5($error).'</p>';if(isset($_SESSION['p5flash'])){echo '<p class="notice" role="status">'.h5($_SESSION['p5flash']).'</p>';unset($_SESSION['p5flash']);}}
const P5_JOBS="SELECT a.*,v.plate_number,v.brand,v.model,v.mileage,s.service_name,b.branch_name,u.full_name AS customer_name,ja.mechanic_id,mu.full_name AS mechanic_name FROM appointments a JOIN vehicles v ON v.vehicle_id=a.vehicle_id JOIN customers c ON c.customer_id=v.customer_id JOIN users u ON u.user_id=c.user_id JOIN service_categories s ON s.service_id=a.service_id JOIN branches b ON b.branch_id=a.branch_id LEFT JOIN job_assignments ja ON ja.appointment_id=a.appointment_id LEFT JOIN employees em ON em.employee_id=ja.mechanic_id LEFT JOIN users mu ON mu.user_id=em.user_id";
const P5_MECHANICS="SELECT em.employee_id,em.employee_code,em.availability,u.full_name FROM employees em JOIN users u ON u.user_id=em.user_id WHERE u.account_status='active' AND EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name='mechanic')";
