
<?php

// ==================================================
// APPLICATION CONFIGURATION
// ==================================================

define('APP_NAME', 'Vehicle Breakdown Assistance');

define('BASE_URL', '/vehicle-breakdown-assistance');

define('APP_ROOT', dirname(__DIR__));

// Timezone
date_default_timezone_set('Asia/Colombo');

// ==================================================
// ERROR HANDLING
// ==================================================

error_reporting(E_ALL);

// Disable displaying errors to website visitors.
// Errors will still be logged.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// ==================================================
// SECURE SESSION CONFIGURATION
// ==================================================

if (session_status() === PHP_SESSION_NONE) {

    $isSecure = !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL . '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}
