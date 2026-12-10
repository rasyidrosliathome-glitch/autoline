<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['path'=>'/autoline/','httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax']);
session_start();
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function db(): PDO { static $pdo; return $pdo ??= Database::connect(); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function verify_csrf(): void { if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Invalid form token. Reload the page.'); } }
function go(string $path): void { header('Location: /autoline/'.$path); exit; }
function current_user(): ?array {
 if (empty($_SESSION['uid'])) return null;
 $q=db()->prepare("SELECT user_id,full_name,email FROM users WHERE user_id=? AND account_status='active'"); $q->execute([$_SESSION['uid']]); $u=$q->fetch();
 if (!$u) { unset($_SESSION['uid']); return null; }
 $q=db()->prepare('SELECT r.role_name FROM roles r JOIN user_roles ur ON r.role_id=ur.role_id WHERE ur.user_id=?'); $q->execute([$u['user_id']]); $u['roles']=$q->fetchAll(PDO::FETCH_COLUMN); return $u;
}
function require_role(string $role): array { $u=current_user(); if (!$u) go('auth/login.php'); if (!in_array($role,$u['roles'],true)) { http_response_code(403); exit('Access denied. <a href="/autoline/auth/portal.php">Return to your portal</a>'); } return $u; }
