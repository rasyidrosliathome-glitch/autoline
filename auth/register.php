<?php
require_once __DIR__.'/../includes/auth.php';
if (current_user()) go('auth/portal.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $name=trim($_POST['full_name']??''); $email=strtolower(trim($_POST['email']??'')); $phone=trim($_POST['phone']??''); $pass=$_POST['password']??'';
 if (!$name || strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150 || !preg_match('/^[0-9+ ()-]{7,30}$/D',$phone) || strlen($pass)<8 || strlen($pass)>72 || $pass!==($_POST['confirm']??'')) $error='Check your details and matching passwords (8 to 72 bytes).';
 else { $pdo=db(); try { $pdo->beginTransaction();
 $q=$pdo->prepare("INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,'customer')"); $q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]); $id=$pdo->lastInsertId();
 $q=$pdo->prepare('INSERT INTO customers(user_id,phone) VALUES(?,?)'); $q->execute([$id,$phone]);
 $q=$pdo->prepare("INSERT INTO user_roles(user_id,role_id) SELECT ?,role_id FROM roles WHERE role_name='customer'"); $q->execute([$id]); if ($q->rowCount()!==1) throw new RuntimeException('Missing role');
 $pdo->commit(); session_regenerate_id(true); $_SESSION['uid']=$id; unset($_SESSION['csrf']); go('auth/portal.php');
 } catch(Throwable $ex) { if($pdo->inTransaction()) $pdo->rollBack(); error_log($ex->getMessage()); $error='Unable to register. Email may already be registered.'; } }
}
$pageTitle='Create Account | Autoline'; require __DIR__.'/../includes/header.php'; ?>
<section class="auth-page"><div class="auth-panel"><a class="back-link" href="/autoline/">← Back to home</a><div class="eyebrow">GET STARTED</div><h1>Create your<br><span>account.</span></h1>
<?php if($error): ?><p role="alert"><?=e($error)?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>">
<label for="name">Full name</label><input id="name" name="full_name" required maxlength="120" autocomplete="name">
<label for="email">Email</label><input id="email" name="email" type="email" required maxlength="150" autocomplete="email">
<label for="phone">Phone</label><input id="phone" name="phone" type="tel" required maxlength="30" autocomplete="tel">
<label for="password">Password</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
<label for="confirm">Confirm password</label><input id="confirm" name="confirm" type="password" required autocomplete="new-password">
<button class="button button-primary button-full">Create account</button></form><p class="auth-switch">Already registered? <a href="login.php">Sign in</a></p></div><div class="auth-side"><div class="auth-side-content"><div class="eyebrow">THE CONNECTED WORKSHOP</div><h2>A better way to care for your car.</h2><p>Bookings, repair updates and vehicle records in one place.</p></div></div></section>
<?php require __DIR__.'/../includes/footer.php'; ?>