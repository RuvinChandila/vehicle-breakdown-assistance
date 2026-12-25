
<?php

// Session is started (securely) by config/app.php.
require_once __DIR__ . '/../config/app.php';

// ================================================
// CUSTOMER AUTHENTICATION
// ================================================

function customer_logged_in(): bool
{
    static $checked = null;

    if (!isset($_SESSION['customer_id'], $_SESSION['customer_name'])) {
        return false;
    }

    if ($checked !== null) {
        return $checked;
    }

    // Re-check the account is still active (admin may have deactivated it).
    global $pdo;

    if (isset($pdo) && $pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare('SELECT status FROM customers WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $_SESSION['customer_id']]);
            $status = $stmt->fetchColumn();

            if ($status !== 'active') {
                unset(
                    $_SESSION['customer_id'],
                    $_SESSION['customer_name'],
                    $_SESSION['customer_email'],
                    $_SESSION['customer_mobile']
                );
                return $checked = false;
            }
        } catch (PDOException $e) {
            error_log('Customer status check failed: ' . $e->getMessage());
        }
    }

    return $checked = true;
}

function require_customer(): void
{
    if (!customer_logged_in()) {

        $_SESSION['redirect_after_login'] =
            $_SERVER['REQUEST_URI'] ?? '/';

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function current_customer_id(): ?int
{
    return customer_logged_in()
        ? (int) $_SESSION['customer_id']
        : null;
}

// ================================================
// CSRF PROTECTION
// ================================================

function customer_csrf_token(): string
{
    if (empty($_SESSION['customer_csrf_token'])) {

        $_SESSION['customer_csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['customer_csrf_token'];
}

function verify_customer_csrf(): bool
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? $_POST['csrf_token']
        ?? '';

    return is_string($token)
        && !empty($_SESSION['customer_csrf_token'])
        && hash_equals(
            $_SESSION['customer_csrf_token'],
            $token
        );
}

// ================================================
// CUSTOMER SESSION CREATION
// ================================================

function customer_login(array $customer): void
{
    session_regenerate_id(true);

    $_SESSION['customer_id'] = (int) $customer['id'];
    $_SESSION['customer_name'] = $customer['full_name'];
    $_SESSION['customer_email'] = $customer['email'];
    $_SESSION['customer_mobile'] = $customer['mobile_number'];

    $_SESSION['customer_csrf_token'] =
        bin2hex(random_bytes(32));
}

// ================================================
// CUSTOMER LOGOUT
// ================================================

function customer_logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax'
            ]
        );
    }

    session_destroy();
}
