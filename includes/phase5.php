<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
function p5rows(string $sql,array $args=[]): array { $q=db()->prepare($sql);$q->execute($args);return $q->fetchAll(); }
function p5run(string $sql,array $args=[]): int { $q=db()->prepare($sql);$q->execute($args);return $q->rowCount(); }
function h5($v): string {return e((string)$v);}
function p5need(bool $ok,string $message): void {if(!$ok)throw new InvalidArgumentException($message);}
function p5token(): void {echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function p5id(string $key): int {return (int)($_POST[$key]??0);}
function p5layout(array $u,string $role,string $title): void { if($role==='customer'){require_once __DIR__.'/customer_workspace.php'; customer_workspace($u,$title);return;}  if($role==='admin'){require_once __DIR__.'/admin_ui.php'; admin_ui($u,match(basename($_SERVER['SCRIPT_NAME']??'')){ 'workshop.php'=>'inspections','employee_profile.php'=>'photo',default=>'billing'},$title);return;} ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h5($title)?> | Autoline</title><link rel="stylesheet" href="/autoline/assets/css/phase5.css?v=1"><link rel="stylesheet" href="/autoline/assets/css/workspace-light.css?v=3"><script defer src="/autoline/assets/js/scroll-restore.js?v=1"></script><link rel="stylesheet" href="/autoline/assets/css/autoline-dark.css?v=signature2"><link rel="stylesheet" href="/autoline/assets/css/navigation-signature.css?v=2studio"><script defer src="/autoline/assets/js/navigation-signature.js?v=2studio"></script><link rel="stylesheet" href="/autoline/assets/css/v6-studio.css?v=1"><link rel="stylesheet" href="/autoline/assets/css/final-ui.css?v=842"><?php if($role==='mechanic'):?><style>
@media screen{
body.mechanic-touch{background:#f4f6f9!important;color:#182a3c!important;color-scheme:light}
body.mechanic-touch .p5-shell{grid-template-columns:210px minmax(0,1fr)!important}
body.mechanic-touch .p5-shell>aside{background:#142536!important;color:#fff!important;padding:18px 12px!important}
body.mechanic-touch .p5-shell>aside :is(a.logo,a.brand){color:#fff!important}
body.mechanic-touch .p5-shell>aside .logo b{background:#e9bb77!important;color:#142536!important}
body.mechanic-touch .p5-shell>aside :is(small,.sig-group-label){color:#bdcbd9!important}
body.mechanic-touch .p5-shell>aside a.sig-link{color:#e3ebf3!important;min-height:48px!important;font-size:14px!important}
body.mechanic-touch .p5-shell>aside a.sig-link.active{background:#30475d!important;color:white!important}
body.mechanic-touch .p5-shell>aside .sig-logout{background:#263b50!important;color:#fff!important}
body.mechanic-touch .p5-shell>main{padding:20px!important;min-width:0!important;width:100%!important;max-width:1500px!important;animation:none}
body.mechanic-touch main :is(button,.button,.btn,select,input:not([type=hidden]):not([type=checkbox]):not([type=radio]),textarea){min-height:48px!important;font-size:16px!important;touch-action:manipulation}
body.mechanic-touch main :is(button,.btn,.button){padding:12px 18px!important;border-radius:10px!important;white-space:normal;max-width:100%}
body.mechanic-touch main :is(input[type=checkbox],input[type=radio]){width:22px;height:22px;accent-color:#946b30}
body.mechanic-touch main :is(a.goldlink,.mv3 a,summary){min-height:48px;display:inline-flex;align-items:center;touch-action:manipulation}
body.mechanic-touch main section{background:white!important;border:1px solid #dce3ea!important;border-radius:16px!important;padding:20px!important;margin:16px 0!important;min-width:0}
body.mechanic-touch main .mv3 .mv-grid{display:grid!important;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr)!important;gap:14px!important}
body.mechanic-touch main .mv3 .mv-stats{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:10px!important}
body.mechanic-touch main .mv3 .mv-stats>div{padding:14px!important;min-width:0}
body.mechanic-touch main .mv3 .mv-job{grid-template-columns:88px minmax(0,1fr)!important;gap:12px!important}
body.mechanic-touch main .mv3 .mv-photo{width:88px!important;height:80px!important}
body.mechanic-touch main .mv3 .mv-job>div:last-child a{width:100%;margin:0}
body.mechanic-touch main .workform{max-width:100%;min-width:0}
body.mechanic-touch main .workform :is(select,input:not([type=hidden]),textarea){max-width:100%;min-width:0}
body.mechanic-touch main .repair-task-row{flex-wrap:wrap}
body.mechanic-touch main .repair-task-control{max-width:100%}
body.mechanic-touch main :is(button,a,summary):active{filter:brightness(.92)}
@media(max-width:1100px){body.mechanic-touch main .mv3 .mv-grid{grid-template-columns:minmax(0,1fr)!important}body.mechanic-touch main .mv3 .mv-job{grid-template-columns:120px minmax(0,1fr)!important}body.mechanic-touch main .mv3 .mv-photo{width:120px!important;height:90px!important}}
@media(max-width:900px){body.mechanic-touch .p5-shell{display:block!important}body.mechanic-touch .p5-shell>main{padding:16px!important}body.mechanic-touch main .mv3 .mv-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:540px){body.mechanic-touch main section{padding:14px!important}body.mechanic-touch main .mv3 .mv-job{grid-template-columns:80px minmax(0,1fr)!important}body.mechanic-touch main .mv3 .mv-photo{width:80px!important;height:70px!important}}
}
</style><?php endif;?></head><body class="workspace-light<?= $role==='mechanic'?' mechanic-touch':'' ?>"><div class="p5-shell"><aside><a class="logo" href="/autoline/"><b>A</b> AUTOLINE</a><small><?=h5(strtoupper($role))?> WORKSPACE</small><a class="active" href="/autoline/<?=h5($role)?>/index.php"><?= $role==='admin'?'Appointments & assignments':($role==='inventory'?'Inventory overview':'My assigned jobs') ?></a><?php require_once __DIR__.'/experience.php'; if(in_array($role,['mechanic','inventory','admin'],true)) echo '<a href="/autoline/workshop.php?role='.h5($role).'">'.($role==='inventory'?'Photo catalogue':'Repair evidence').'</a>'; ?><a href="/autoline/employee_profile.php">Profile photo</a><?php require_once __DIR__.'/portal_switch.php'; echo portal_switch($u,$role); ?><form method="post" action="/autoline/auth/logout.php"><?php p5token();?><button>Sign out</button></form></aside><main><?php workspace_notification_header($u,$role); ?><div class="eyebrow">WORKSPACE / <?=h5(strtoupper($role))?></div><h1><?=h5($title)?></h1><p class="muted">Welcome, <?=h5($u['full_name'])?>.</p><?php }
function p5end(): void {echo '</main></div></body></html>';}
function p5status(string $s): void {echo '<span class="status '.h5($s).'">'.h5(ucfirst(str_replace('_',' ',$s))).'</span>';}
function p5message(string $error): void {if($error!=='')echo '<p class="notice error" role="alert">'.h5($error).'</p>';if(isset($_SESSION['p5flash'])){echo '<p class="notice" role="status">'.h5($_SESSION['p5flash']).'</p>';unset($_SESSION['p5flash']);}}
const P5_JOBS="SELECT a.*,v.plate_number,v.brand,v.model,v.mileage,COALESCE(a.requested_services,s.service_name) AS service_name,b.branch_name,u.full_name AS customer_name,ja.mechanic_id,mu.full_name AS mechanic_name FROM appointments a JOIN vehicles v ON v.vehicle_id=a.vehicle_id JOIN customers c ON c.customer_id=v.customer_id JOIN users u ON u.user_id=c.user_id JOIN service_categories s ON s.service_id=a.service_id JOIN branches b ON b.branch_id=a.branch_id LEFT JOIN job_assignments ja ON ja.appointment_id=a.appointment_id LEFT JOIN employees em ON em.employee_id=ja.mechanic_id LEFT JOIN users mu ON mu.user_id=em.user_id";
const P5_MECHANICS="SELECT em.employee_id,em.employee_code,em.availability,u.full_name FROM employees em JOIN users u ON u.user_id=em.user_id WHERE u.account_status='active' AND EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id AND r.role_name='mechanic')";
