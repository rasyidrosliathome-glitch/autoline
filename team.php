<?php
$pageTitle = 'Our Team | Autoline';
$activePage = 'team';
require_once __DIR__.'/config/database.php';
$staff=[];$unavailable=false;
$groups=['mechanic'=>['Mechanics','Vehicle servicing, diagnostics and repairs.','Mechanic'], 'inventory'=>['Inventory Officers','Spare parts and inventory management.','Inventory Officer'], 'driver'=>['Tow Truck Drivers','Roadside assistance and vehicle recovery.','Tow Truck Driver']];
function team_escape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
try {
 $pdo=Database::connect();
 $staff=$pdo->query("SELECT u.user_id,u.full_name,em.job_title,r.role_name,EXISTS(SELECT 1 FROM employee_photos p WHERE p.user_id=u.user_id) AS has_photo FROM employees em JOIN users u ON u.user_id=em.user_id JOIN user_roles ur ON ur.user_id=u.user_id JOIN roles r ON r.role_id=ur.role_id WHERE u.account_status='active' AND r.role_name IN ('mechanic','inventory','driver') AND NOT EXISTS(SELECT 1 FROM user_roles ar JOIN roles rr ON rr.role_id=ar.role_id WHERE ar.user_id=u.user_id AND rr.role_name='admin') ORDER BY u.full_name,u.user_id")->fetchAll();
} catch(Throwable $ex){error_log('Team directory: '.$ex->getMessage());$unavailable=true;}
require_once __DIR__.'/includes/header.php';
?>
<style>
.public-v2 .team-directory{max-width:1440px;margin:auto;padding:64px 6% 80px}.public-v2 .team-directory .team-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:24px;margin-top:32px}.public-v2 .team-directory .team-person{overflow:hidden;border:1px solid #ded8ce;border-radius:12px;background:#fff;color:#172638;box-shadow:0 4px 16px #17263808}.public-v2 .team-portrait{aspect-ratio:4/5;position:relative;background:#eae5dc;display:grid;place-items:center;overflow:hidden}.public-v2 .team-portrait span{font-size:48px;color:#806335;font-weight:600}.public-v2 .team-portrait img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 30%}.public-v2 .team-directory .team-copy{padding:20px}.public-v2 .team-copy h3{color:#172638;margin:0 0 6px;font-size:19px;overflow-wrap:anywhere}.public-v2 .team-copy p{color:#536273;margin:0;font-size:14px;line-height:1.5;overflow-wrap:anywhere}@media(max-width:900px){.public-v2 .team-directory .team-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:480px){.public-v2 .team-directory{padding:40px 6%}.public-v2 .team-directory .team-grid{grid-template-columns:1fr}}
 .public-v2 .team-group{margin-top:48px;padding-top:32px;border-top:1px solid #c6aa78}.public-v2 .team-group-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}.public-v2 .team-group-heading h3{font-size:clamp(24px,3vw,34px);color:#172638;margin:0}.public-v2 .team-group-count{font-size:13px;color:#806335;border:1px solid #ded8ce;border-radius:30px;padding:6px 12px}.public-v2 .team-group>p{color:#536273;margin:10px 0 0}
</style>
<section class="signature-inner team-intro page-hero page-hero-light"><div class="eyebrow">OUR TEAM</div><h1>People behind<br><span>the service.</span></h1><p>Great workshop experiences come from people working together. Meet the team behind every Autoline journey.</p></section>
<section class="section ap-section team-directory"><div class="eyebrow">MEET OUR PEOPLE</div><h2>Driven by expertise.</h2><p>From vehicle care to roadside assistance, our people keep every service moving.</p>
<?php if($unavailable): ?><p>Our team directory is temporarily unavailable.</p><?php else: foreach($groups as $role=>$group): $members=array_values(array_filter($staff,static fn($person)=>$person['role_name']===$role)); ?>
<section class="team-group"><div class="team-group-heading"><h3><?=team_escape($group[0])?></h3><span class="team-group-count"><?=count($members)?> team member<?=count($members)===1?'':'s'?></span></div><p><?=team_escape($group[1])?></p>
<?php if(!$members): ?><p>Team profiles will appear here when available.</p><?php else: ?>
<div class="team-grid"><?php foreach($members as $person): $name=$person['full_name'];$title=$group[2];$initial=function_exists('mb_substr')?mb_substr($name,0,1,'UTF-8'):substr($name,0,1); ?>
<article class="team-person"><div class="team-portrait"><span aria-hidden="true"><?=team_escape(strtoupper($initial))?></span><?php if($person['has_photo']): ?><img src="/autoline/team_photo.php?id=<?=(int)$person['user_id']?>" alt="<?=team_escape($name)?>" loading="lazy" onerror="this.remove() "><?php endif; ?></div><div class="team-copy"><h3><?=team_escape($name)?></h3><p><?=team_escape($title)?></p></div></article>
<?php endforeach; ?></div><?php endif; ?></section><?php endforeach; endif; ?></section>
<?php require_once __DIR__.'/includes/footer.php'; ?>
