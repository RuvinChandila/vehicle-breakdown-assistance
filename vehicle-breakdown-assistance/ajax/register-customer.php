
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
    $pdo = $conn;
}

function registration_response(
    bool $success,
    string $message,
    int $status = 200
): void {

    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    registration_response(
        false,
        'Invalid request method.',
        405
    );
}

if (customer_logged_in()) {

    registration_response(
        false,
        'You are already logged in.',
        409
    );
}

if (!verify_customer_csrf()) {

    registration_response(
        false,
        'Your session has expired. Refresh the page and try again.',
        403
    );
}

if (!isset($pdo) || !($pdo instanceof PDO)) {

    registration_response(
        false,
        'Database connection unavailable.',
        500
    );
}

$fullName = trim($_POST['full_name'] ?? '');
$mobile = normalize_mobile($_POST['mobile_number'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// ================================================
// VALIDATION
// ================================================

if ($fullName === '' || mb_strlen($fullName) > 100) {

    registration_response(
        false,
        'Enter a valid full name.'
    );
}

if (!preg_match("/^[\p{L}\p{M} .'-]+$/u", $fullName)) {

    registration_response(
        false,
        'Your name contains invalid characters.'
    );
}

if (!valid_sri_lankan_mobile($mobile)) {

    registration_response(
        false,
        'Enter a valid Sri Lankan mobile number, e.g. 0771234567.'
    );
}

if (
    !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 150
) {

    registration_response(
        false,
        'Enter a valid email address.'
    );
}

if (strlen($password) < 8 || strlen($password) > 72) { // bcrypt limit is 72 bytes

    registration_response(
        false,
        'Password must contain between 8 and 72 characters.'
    );
}

if ($password !== $confirmPassword) {

    registration_response(
        false,
        'Passwords do not match.'
    );
}

// ================================================
// CHECK EXISTING ACCOUNT
// ================================================

try {

    $stmt = $pdo->prepare("
        SELECT id
        FROM customers
        WHERE email = :email
           OR mobile_number = :mobile
        LIMIT 1
    ");

    $stmt->execute([
        ':email' => $email,
        ':mobile' => $mobile
    ]);

    if ($stmt->fetch()) {

        registration_response(
            false,
            'An account already exists with this email or mobile number.'
        );
    }

    // ============================================
    // HASH PASSWORD
    // ============================================

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    if ($hashedPassword === false) {

        registration_response(
            false,
            'Unable to secure your password.',
            500
        );
    }

    // ============================================
    // CREATE CUSTOMER
    // ============================================

    $stmt = $pdo->prepare("
        INSERT INTO customers (
            full_name,
            mobile_number,
            email,
            password,
            status,
            created_at
        )
        VALUES (
            :full_name,
            :mobile,
            :email,
            :password,
            'active',
            NOW()
        )
    ");

    $stmt->execute([
        ':full_name' => $fullName,
        ':mobile' => $mobile,
        ':email' => $email,
        ':password' => $hashedPassword
    ]);

    registration_response(
        true,
        'Your account has been created successfully. You can now log in.'
    );

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {

        registration_response(
            false,
            'This email address or mobile number is already registered.'
        );
    }

    error_log('Customer registration error: ' . $e->getMessage());

    registration_response(
        false,
        'A database error occurred. Please try again later.',
        500
    );
}
