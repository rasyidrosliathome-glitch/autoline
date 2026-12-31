<?php
// Create config/hosting.php ONLY in the hosting control panel. Keep this guard.
if (!defined('AUTOLINE_HOSTED')) {
    http_response_code(404);
    exit;
}
return [
    'enabled' => false,
    'public_forms' => false,
    'host' => '',
    'name' => '',
    'user' => '',
    'password' => '',
];
