<?php
$pageTitle = 'Sign In | Autoline';
$activePage = '';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-page"><div class="auth-panel"><a class="back-link" href="/autoline/index.php">← Back to home</a><div class="eyebrow">WELCOME BACK</div><h1>Sign in to<br><span>Autoline.</span></h1><p>Access your vehicle services and account.</p><form action="#" method="post" data-demo-form><label for="login-email">Email address</label><input id="login-email" type="email" name="email" placeholder="you@example.com" required><label for="login-password">Password</label><input id="login-password" type="password" name="password" placeholder="Enter your password" required><button class="button button-primary button-full" type="submit">Sign in <span>→</span></button></form><p class="auth-switch">Don't have an account? <a href="/autoline/auth/register.php">Create one</a></p><p class="form-note">Authentication will be connected to MySQL in Phase 3.</p></div><div class="auth-side"><div class="auth-side-content"><span class="brand-mark">A</span><h2>Your workshop<br>experience, connected.</h2><p>Bookings, updates and service records in one place.</p></div></div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
