<?php
require_once __DIR__.'/../includes/auth.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf(); $_SESSION=[]; $p=session_get_cookie_params(); setcookie(session_name(),'',time()-3600,$p['path'],$p['domain'],$p['secure'],$p['httponly']); session_destroy(); go('auth/login.php');
