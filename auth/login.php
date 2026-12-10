<?php
require_once __DIR__.'/../includes/auth.php';
if(current_user()) go('auth/portal.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') { verify_csrf();
 if (time() < ($_SESSION['retry_after']??0)) { $error='Please wait before trying again.'; }
 else { $q=db()->prepare("SELECT user_id,password_hash FROM users WHERE email=? AND account_status='active'"); $q->execute([strtolower(trim($_POST['email']??''))]); $u=$q->fetch();
 if($u && password_verify($_POST['password']??'', $u['password_hash'])) { session_regenerate_id(true); $_SESSION=['uid'=>$u['user_id']]; go('auth/portal.php'); }
 $_SESSION['failures']=($_SESSION['failures']??0)+1; if($_SESSION['failures']>=5){$_SESSION['retry_after']=time()+60; $_SESSION['failures']=0;} $error='Invalid email or password.'; }
}
$pageTitle='Sign In | Autoline'; require __DIR__.'/../includes/header.php'; ?>
<section class="auth-page"><div class="auth-panel"><a class="back-link" href="/autoline/">← Back to home</a><div class="eyebrow">WELCOME BACK</div><h1>Sign in to<br><span>Autoline.</span></h1><?php if($error): ?><p role="alert"><?=e($error)?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label for="email">Email address</label><input id="email" type="email" name="email" required autocomplete="username"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"><button class="button button-primary button-full">Sign in</button></form><p class="auth-switch">New here? <a href="register.php">Create account</a></p></div><div class="auth-side"><div class="auth-side-content"><div class="eyebrow">THE CONNECTED WORKSHOP</div><h2>Your service journey starts here.</h2><p>Bookings, repair updates and vehicle records in one place.</p></div></div></section><?php require __DIR__.'/../includes/footer.php'; ?>