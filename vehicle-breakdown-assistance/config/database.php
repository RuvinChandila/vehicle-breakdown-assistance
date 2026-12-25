
<?php

require_once __DIR__ . '/app.php';

// ==================================================
// DATABASE CONFIGURATION
// ==================================================

$db_host = 'localhost';
$db_name = 'vehicle_breakdown_assistance';
$db_user = 'root';
$db_pass = '123456';

$charset = 'utf8mb4';

// ==================================================
// PDO DATABASE CONNECTION
// ==================================================

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    PDO::ATTR_EMULATE_PREPARES => false,

    PDO::ATTR_STRINGIFY_FETCHES => false
];

try {

    $pdo = new PDO(
        $dsn,
        $db_user,
        $db_pass,
        $options
    );

} catch (PDOException $e) {

    error_log('Database connection error: ' . $e->getMessage());

    http_response_code(500);

    exit(
        'Database connection failed. '
        . 'Please check config/database.php and MySQL.'
    );
}
