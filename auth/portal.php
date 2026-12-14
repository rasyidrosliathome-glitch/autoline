<?php
require_once __DIR__.'/../includes/auth.php';
$u=current_user(); if(!$u) go('auth/login.php');
$roles=array_values(array_intersect(['customer','mechanic','inventory','admin','driver'],$u['roles']));
if(count($roles)===1) go($roles[0].'/index.php');
$pageTitle='Choose portal | Autoline'; require __DIR__.'/../includes/header.php'; ?>
<section class="section"><h1>Welcome, <?=e($u['full_name'])?></h1><?php foreach($roles as $r): ?><p><a class="button button-primary" href="/autoline/<?=e($r)?>/index.php"><?=e($r==='driver'?'Tow truck driver':ucfirst($r))?> portal</a></p><?php endforeach; ?><?php if(!$roles): ?><p>No role assigned. Contact your administrator.</p><?php endif; ?><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="button button-dark">Sign out</button></form></section><?php require __DIR__.'/../includes/footer.php'; ?>