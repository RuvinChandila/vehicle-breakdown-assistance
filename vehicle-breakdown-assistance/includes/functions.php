
<?php

require_once __DIR__ . '/../config/app.php';

// ==================================================
// REDIRECT
// ==================================================

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ==================================================
// OUTPUT ESCAPING
// ==================================================

function e($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==================================================
// CSRF PROTECTION
// ==================================================

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . e(csrf_token())
        . '">';
}

function verify_csrf_token(?string $submittedToken = null): bool
{
    $submittedToken ??= $_POST['csrf_token'] ?? '';

    return is_string($submittedToken)
        && !empty($_SESSION['csrf_token'])
        && hash_equals(
            $_SESSION['csrf_token'],
            $submittedToken
        );
}

function require_csrf(): void
{
    if (!verify_csrf_token()) {

        http_response_code(403);

        exit('Invalid security token. Please refresh and try again.');
    }
}

// ==================================================
// BOOKING REFERENCE GENERATOR
// ==================================================

function generate_booking_reference(): string
{
    return 'RR-' . strtoupper(bin2hex(random_bytes(5)));
}

// ==================================================
// VALIDATION HELPERS
// ==================================================

function valid_email(string $email): bool
{
    return filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    ) !== false;
}

function valid_sri_lankan_mobile(string $mobile): bool
{
    return preg_match('/^(?:\+94|0)7[0-9]{8}$/', $mobile) === 1;
}

// Normalise to the 07XXXXXXXX form so +94771234567 and 0771234567 match.
function normalize_mobile(string $mobile): string
{
    $mobile = preg_replace('/[\s-]+/', '', trim($mobile));

    if (strpos($mobile, '+94') === 0) {
        $mobile = '0' . substr($mobile, 3);
    }

    return $mobile;
}

// ==================================================
// LOGIN THROTTLING (table: login_attempts)
// ==================================================

function login_blocked(PDO $pdo, string $scope, string $identifier, int $max = 5, int $minutes = 15): bool
{
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM login_attempts
            WHERE scope = ? AND attempt_key = ?
              AND attempted_at > (NOW() - INTERVAL {$minutes} MINUTE)
        ");
        $stmt->execute([$scope, hash('sha256', strtolower($identifier) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''))]);
        return (int) $stmt->fetchColumn() >= $max;
    } catch (PDOException $e) {
        error_log('login_blocked: ' . $e->getMessage());
        return false;
    }
}

function login_failed(PDO $pdo, string $scope, string $identifier): void
{
    try {
        $pdo->prepare('INSERT INTO login_attempts (scope, attempt_key) VALUES (?, ?)')
            ->execute([$scope, hash('sha256', strtolower($identifier) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''))]);
    } catch (PDOException $e) {
        error_log('login_failed: ' . $e->getMessage());
    }
}

function login_cleared(PDO $pdo, string $scope, string $identifier): void
{
    try {
        $pdo->prepare('DELETE FROM login_attempts WHERE scope = ? AND attempt_key = ?')
            ->execute([$scope, hash('sha256', strtolower($identifier) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''))]);
    } catch (PDOException $e) {
        error_log('login_cleared: ' . $e->getMessage());
    }
}
