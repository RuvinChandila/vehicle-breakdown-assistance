
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['admin_settings_csrf'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    header('Location: index.php?error=' . urlencode('Security validation failed. Please refresh and try again.'));
    exit;
}

$allowedSettings = [
    'website_name',
    'website_tagline',
    'contact_email',
    'contact_phone',
    'business_address',
    'business_city',
    'business_country',
    'currency',
    'booking_advance_days',
    'allow_guest_bookings',
    'maintenance_mode'
];

$settings = [];

foreach ($allowedSettings as $key) {
    $settings[$key] = trim((string)($_POST[$key] ?? ''));
}

$errors = [];

// Website name
if ($settings['website_name'] === '') {
    $errors[] = 'Website name is required.';
} elseif (mb_strlen($settings['website_name']) > 150) {
    $errors[] = 'Website name cannot exceed 150 characters.';
}

// Tagline
if (mb_strlen($settings['website_tagline']) > 255) {
    $errors[] = 'Website tagline cannot exceed 255 characters.';
}

// Email
if (
    $settings['contact_email'] !== '' &&
    (
        mb_strlen($settings['contact_email']) > 150 ||
        !filter_var($settings['contact_email'], FILTER_VALIDATE_EMAIL)
    )
) {
    $errors[] = 'Please enter a valid contact email address.';
}

// Telephone
if (mb_strlen($settings['contact_phone']) > 30) {
    $errors[] = 'Contact telephone cannot exceed 30 characters.';
}

// Business address
if (mb_strlen($settings['business_address']) > 1000) {
    $errors[] = 'Business address cannot exceed 1000 characters.';
}

// City
if (mb_strlen($settings['business_city']) > 100) {
    $errors[] = 'City cannot exceed 100 characters.';
}

// Country
if (mb_strlen($settings['business_country']) > 100) {
    $errors[] = 'Country cannot exceed 100 characters.';
}

// Currency
if (!in_array($settings['currency'], ['LKR', 'USD'], true)) {
    $errors[] = 'Invalid currency selection.';
}

// Advance booking period
if (
    !ctype_digit($settings['booking_advance_days']) ||
    (int)$settings['booking_advance_days'] < 1 ||
    (int)$settings['booking_advance_days'] > 365
) {
    $errors[] = 'Advance booking period must be between 1 and 365 days.';
}

// Guest booking
if (!in_array($settings['allow_guest_bookings'], ['yes', 'no'], true)) {
    $errors[] = 'Invalid guest booking preference.';
}

// Maintenance mode
if (!in_array($settings['maintenance_mode'], ['yes', 'no'], true)) {
    $errors[] = 'Invalid maintenance mode selection.';
}

if (!empty($errors)) {
    $_SESSION['admin_settings_errors'] = $errors;

    header('Location: index.php?error=' . urlencode('Please check the submitted settings.'));
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO system_settings (
            setting_key,
            setting_value
        ) VALUES (
            :setting_key,
            :setting_value
        )
        ON DUPLICATE KEY UPDATE
            setting_value = VALUES(setting_value)
    ");

    foreach ($settings as $key => $value) {
        $stmt->execute([
            'setting_key' => $key,
            'setting_value' => $value
        ]);
    }

    $pdo->commit();

    header('Location: index.php?message=' . urlencode('All system settings were saved successfully.'));
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('System settings save error: ' . $e->getMessage());

    header('Location: index.php?error=' . urlencode('Unable to save settings. Please try again.'));
    exit;
}
