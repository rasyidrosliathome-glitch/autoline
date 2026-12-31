<?php
declare(strict_types=1);

// Local CLI only. No hosted setup route, database access, hardcoded secrets or personal records.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc !== 1 || PHP_VERSION_ID < 80200) { exit("Use PHP 8.2 or newer without arguments.\n"); }
$private = rtrim((string)(getenv('USERPROFILE') ?: getenv('HOME')), '/\\');
if (!$private || !is_dir($private)) { exit("Home directory unavailable.\n"); }
$folder = $private.'/autoline-private-'.bin2hex(random_bytes(6));
$inside = realpath(__DIR__.'/../..');
if (str_starts_with(strtolower((string)realpath($private)), strtolower($inside)) || !mkdir($folder, 0700)) {
    exit("Choose a private home directory outside the repository.\n");
}
$gate = bin2hex(random_bytes(20));
$details = "Vercel AUTOLINE_DEMO_KEY: ".$gate."\nBrowser username: demo\n\nAutoline sign-ins (private):\n";
$sql = "-- Temporary synthetic users only. Run once after schema.sql in the blank demo database.\nSTART TRANSACTION;\n";
foreach (['admin','customer','mechanic','inventory'] as $role) {
    $pass = bin2hex(random_bytes(12));
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $address = $role.'@example.invalid';
    $title = ucfirst($role);
    $details .= "$address  $pass\n";
    $sql .= "INSERT INTO users(full_name,email,password_hash,role) VALUES('Test $title','$address','$hash','$role');\n";
    $sql .= "INSERT INTO user_roles(user_id,role_id) SELECT u.user_id,r.role_id FROM users u JOIN roles r ON r.role_name='$role' WHERE u.email='$address';\n";
    if ($role === 'customer') {
        $sql .= "INSERT INTO customers(user_id) SELECT user_id FROM users WHERE email='$address';\n";
    } else {
        $sql .= "INSERT INTO employees(user_id,employee_code,job_title) SELECT user_id,'TEST-$role','$title' FROM users WHERE email='$address';\n";
    }
}
$sql .= "COMMIT;\n";
if (!file_put_contents($folder.'/logins.txt', $details) || !file_put_contents($folder.'/demo.sql', $sql)) {
    exit("Unable to save private files. Check permissions.\n");
}
chmod($folder.'/logins.txt',0600);
chmod($folder.'/demo.sql',0600);
echo 'Created private setup files in your home directory: '.basename($folder).PHP_EOL;
echo "Use demo.sql in the provider console only. Keep logins.txt private. Do not upload or commit either file.\n";
