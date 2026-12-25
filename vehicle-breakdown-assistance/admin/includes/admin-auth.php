
<?php

/*
|--------------------------------------------------------------------------
| RoadRescue - Admin Authentication
|--------------------------------------------------------------------------
*/

// Core configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Database connection compatibility
if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
}

// Validate PDO connection
if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log('RoadRescue Admin: Database connection not available.');
    http_response_code(500);
    exit('A system error occurred. Please try again later.');
}


/*
|--------------------------------------------------------------------------
| Admin Authentication Configuration
|--------------------------------------------------------------------------
*/

if (!defined('ADMIN_SESSION_TIMEOUT')) {
    define('ADMIN_SESSION_TIMEOUT', 1800); // 30 minutes
}


/*
|--------------------------------------------------------------------------
| Check Admin Login Status
|--------------------------------------------------------------------------
*/

if (!function_exists('admin_is_logged_in')) {

    function admin_is_logged_in(): bool
    {
        return isset($_SESSION['admin_id'])
            && filter_var(
                $_SESSION['admin_id'],
                FILTER_VALIDATE_INT
            ) !== false
            && (int)$_SESSION['admin_id'] > 0;
    }
}


/*
|--------------------------------------------------------------------------
| Require Admin Login
|--------------------------------------------------------------------------
*/

if (!function_exists('require_admin_login')) {

    function require_admin_login(): void
    {
        global $pdo;

        // Check login session
        if (!admin_is_logged_in()) {

            header('Location: ' . BASE_URL . '/admin/login.php');
            exit;
        }

        // Check session activity timestamp
        $lastActivity = $_SESSION['admin_last_activity'] ?? null;

        if (
            !is_int($lastActivity) ||
            $lastActivity <= 0 ||
            (time() - $lastActivity) > ADMIN_SESSION_TIMEOUT
        ) {

            admin_logout();

            header(
                'Location: ' .
                BASE_URL .
                '/admin/login.php?message=timeout'
            );

            exit;
        }

        // Verify the admin account still exists and is active
        try {

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    username,
                    email,
                    status
                FROM admins
                WHERE id = :admin_id
                LIMIT 1
            ");

            $stmt->execute([
                'admin_id' => (int)$_SESSION['admin_id']
            ]);

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {

            error_log(
                'RoadRescue Admin Authentication Error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to verify your administrator account.');
        }

        // Reject deleted or inactive accounts
        if (!$admin || $admin['status'] !== 'active') {

            admin_logout();

            header(
                'Location: ' .
                BASE_URL .
                '/admin/login.php?message=account'
            );

            exit;
        }

        // Refresh admin session information
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_email'] = $admin['email'];

        // Update activity timestamp
        $_SESSION['admin_last_activity'] = time();
    }
}


/*
|--------------------------------------------------------------------------
| Admin Logout
|--------------------------------------------------------------------------
*/

if (!function_exists('admin_logout')) {

    function admin_logout(): void
    {
        // Remove admin-specific session information
        unset(
            $_SESSION['admin_id'],
            $_SESSION['admin_username'],
            $_SESSION['admin_email'],
            $_SESSION['admin_last_activity']
        );

        // Regenerate session ID
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}

