
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

function location_response($success, $message, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    location_response(false, 'Invalid request method.', 405);
}

if (!verify_customer_csrf()) {
    location_response(false, 'Session expired. Refresh the page.', 403);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    location_response(false, 'Invalid location data.', 400);
}

$latitude = filter_var(
    $data['latitude'] ?? null,
    FILTER_VALIDATE_FLOAT
);

$longitude = filter_var(
    $data['longitude'] ?? null,
    FILTER_VALIDATE_FLOAT
);

$address = trim($data['address'] ?? '');

if ($latitude === false || $longitude === false) {
    location_response(false, 'Invalid coordinates.', 422);
}

if ($latitude < -90 || $latitude > 90) {
    location_response(false, 'Invalid latitude.', 422);
}

if ($longitude < -180 || $longitude > 180) {
    location_response(false, 'Invalid longitude.', 422);
}

if ($address === '') {
    $address = 'Selected map location';
}

if (strlen($address) > 1000) {
    location_response(false, 'Address is too long.', 422);
}

// Store location in the current PHP session.
// This works for both guest and registered customers.
$_SESSION['customer_location'] = [
    'latitude' => (float) $latitude,
    'longitude' => (float) $longitude,
    'address' => $address,
    'updated_at' => date('Y-m-d H:i:s')
];

location_response(true, 'Location saved successfully.');
