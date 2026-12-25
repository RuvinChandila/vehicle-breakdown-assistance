
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
    $pdo = $conn;
}

function login_response(
    bool $success,
    string $message,
    int $status = 200,
    array $extra = []
): void {

    http_response_code($status);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    login_response(false, 'Invalid request method.', 405);
}

if (customer_logged_in()) {

    login_response(false, 'You are already logged in.', 409);
}

if (!verify_customer_csrf()) {

    login_response(false, 'Session expired. Refresh the page.', 403);
}

if (!isset($pdo) || !($pdo instanceof PDO)) {

    login_response(false, 'Database connection unavailable.', 500);
}

$identifier = trim($_POST['login_identifier'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {

    login_response(false, 'Enter your login details.');
}

$identifier = filter_var($identifier, FILTER_VALIDATE_EMAIL)
    ? strtolower($identifier)
    : normalize_mobile($identifier);

if (login_blocked($pdo, 'customer', $identifier)) {

    login_response(
        false,
        'Too many failed attempts. Please try again in 15 minutes.',
        429
    );
}

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            full_name,
            mobile_number,
            email,
            password,
            status
        FROM customers
        WHERE email = :email
           OR mobile_number = :mobile
        LIMIT 1
    ");

    $stmt->execute([
        ':email' => $identifier,
        ':mobile' => $identifier
    ]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$customer ||
        !password_verify($password, $customer['password'])
    ) {

        login_failed($pdo, 'customer', $identifier);

        login_response(
            false,
            'Incorrect email/mobile number or password.',
            401
        );
    }

    if ($customer['status'] !== 'active') {

        login_response(
            false,
            'Your account is currently inactive. Please contact the administrator.',
            403
        );
    }

    login_cleared($pdo, 'customer', $identifier);

    customer_login($customer);

    // Update password hash if PHP's default algorithm changes.
    if (password_needs_rehash(
        $customer['password'],
        PASSWORD_DEFAULT
    )) {

        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $update = $pdo->prepare("
            UPDATE customers
            SET password = :password
            WHERE id = :id
        ");

        $update->execute([
            ':password' => $newHash,
            ':id' => $customer['id']
        ]);
    }

    login_response(
        true,
        'Login successful.',
        200
    );

} catch (PDOException $e) {

    error_log('Customer login error: ' . $e->getMessage());

    login_response(
        false,
        'A database error occurred. Please try again.',
        500
    );
}
