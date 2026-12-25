
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    exit('Database connection not found.');
}

$providerId = filter_input(INPUT_GET, 'provider_id', FILTER_VALIDATE_INT);

if (!$providerId) {
    header('Location: ' . BASE_URL . '/find-providers.php');
    exit;
}

// Get approved and active provider.
$stmt = $pdo->prepare("
    SELECT *
    FROM service_providers
    WHERE id = ?
      AND registration_status = 'approved'
      AND availability_status = 'active'
    LIMIT 1
");
$stmt->execute([$providerId]);
$provider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    http_response_code(404);
    exit('Service provider not found or unavailable.');
}

// Get provider's active services.
$stmt = $pdo->prepare("
    SELECT s.id, s.service_name
    FROM provider_services ps
    INNER JOIN services s ON s.id = ps.service_id
    WHERE ps.provider_id = ?
      AND s.status = 'active'
    ORDER BY s.service_name ASC
");
$stmt->execute([$providerId]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Customer defaults.
$customerName = '';
$customerMobile = '';
$customerEmail = '';

if (customer_logged_in()) {
    $stmt = $pdo->prepare("
        SELECT full_name, mobile_number, email
        FROM customers
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([current_customer_id()]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($customer) {
        $customerName = $customer['full_name'];
        $customerMobile = $customer['mobile_number'];
        $customerEmail = $customer['email'];
    }
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_customer_csrf()) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    $old = [
        'customer_name' => trim($_POST['customer_name'] ?? ''),
        'customer_mobile' => trim($_POST['customer_mobile'] ?? ''),
        'customer_email' => trim($_POST['customer_email'] ?? ''),
        'vehicle_type' => trim($_POST['vehicle_type'] ?? ''),
        'vehicle_registration_number' => trim($_POST['vehicle_registration_number'] ?? ''),
        'assistance_type' => trim($_POST['assistance_type'] ?? ''),
        'breakdown_description' => trim($_POST['breakdown_description'] ?? ''),
        'breakdown_address' => trim($_POST['breakdown_address'] ?? ''),
        'breakdown_latitude' => trim($_POST['breakdown_latitude'] ?? ''),
        'breakdown_longitude' => trim($_POST['breakdown_longitude'] ?? ''),
        'booking_date' => trim($_POST['booking_date'] ?? ''),
        'booking_time' => trim($_POST['booking_time'] ?? ''),
        'additional_notes' => trim($_POST['additional_notes'] ?? '')
    ];

    foreach ([
        'customer_name' => 'Customer name',
        'customer_mobile' => 'Mobile number',
        'vehicle_type' => 'Vehicle type',
        'assistance_type' => 'Assistance type',
        'breakdown_description' => 'Breakdown description',
        'breakdown_address' => 'Breakdown address',
        'booking_date' => 'Booking date',
        'booking_time' => 'Booking time'
    ] as $field => $label) {
        if ($old[$field] === '') {
            $errors[] = $label . ' is required.';
        }
    }

    if (
        $old['customer_email'] !== '' &&
        !filter_var($old['customer_email'], FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    $old['customer_mobile'] = normalize_mobile($old['customer_mobile']);

    if (!valid_sri_lankan_mobile($old['customer_mobile'])) {
        $errors[] = 'Enter a valid Sri Lankan mobile number, e.g. 0771234567.';
    }

    if (strlen($old['customer_name']) > 150) {
        $errors[] = 'Customer name is too long.';
    }

    $date = DateTime::createFromFormat('Y-m-d', $old['booking_date']);
    $validDate = $date && $date->format('Y-m-d') === $old['booking_date'];

    if (!$validDate || $old['booking_date'] < date('Y-m-d')) {
        $errors[] = 'Please select a valid booking date that is not in the past.';
    } elseif ($old['booking_date'] > date('Y-m-d', strtotime('+365 days'))) {
        $errors[] = 'Booking date is too far in the future.';
    }

    $time = DateTime::createFromFormat('H:i', $old['booking_time']);

    if (!$time || $time->format('H:i') !== $old['booking_time']) {
        $errors[] = 'Please select a valid booking time.';
    }

    if (
        $validDate && $time && $time->format('H:i') === $old['booking_time'] &&
        $old['booking_date'] . ' ' . $old['booking_time'] < date('Y-m-d H:i')
    ) {
        $errors[] = 'The selected time has already passed.';
    }

    // Length limits matching the database columns.
    if (mb_strlen($old['breakdown_address']) > 500) {
        $errors[] = 'Breakdown address is too long.';
    }
    if (mb_strlen($old['breakdown_description']) > 2000 || mb_strlen($old['additional_notes']) > 2000) {
        $errors[] = 'Description or notes are too long (max 2000 characters).';
    }

    // Verify the selected service belongs to this provider.
    $serviceExists = false;

    if ($old['assistance_type'] !== '') {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM provider_services ps
            INNER JOIN services s ON s.id = ps.service_id
            WHERE ps.provider_id = ?
              AND s.service_name = ?
              AND s.status = 'active'
        ");
        $stmt->execute([$providerId, $old['assistance_type']]);
        $serviceExists = (int)$stmt->fetchColumn() > 0;
    }

    if (!$serviceExists) {
        $errors[] = 'Please select a valid service offered by this provider.';
    }

    // Validate optional coordinates.
    $latitude = null;
    $longitude = null;

    if ($old['breakdown_latitude'] !== '' || $old['breakdown_longitude'] !== '') {
        if (
            !is_numeric($old['breakdown_latitude']) ||
            !is_numeric($old['breakdown_longitude'])
        ) {
            $errors[] = 'Please select a valid location on the map.';
        } else {
            $latitude = (float)$old['breakdown_latitude'];
            $longitude = (float)$old['breakdown_longitude'];

            if ($latitude < -90 || $latitude > 90 ||
                $longitude < -180 || $longitude > 180) {
                $errors[] = 'The selected coordinates are invalid.';
            }
        }
    }

    if (!$errors) {
        try {
            $bookingReference = generate_booking_reference();

            $customerId = customer_logged_in()
                ? current_customer_id()
                : null;

            $stmt = $pdo->prepare("
                INSERT INTO bookings (
                    booking_reference,
                    customer_id,
                    customer_name,
                    customer_mobile,
                    customer_email,
                    provider_id,
                    vehicle_type,
                    vehicle_registration_number,
                    breakdown_description,
                    assistance_type,
                    breakdown_address,
                    breakdown_latitude,
                    breakdown_longitude,
                    booking_date,
                    booking_time,
                    additional_notes,
                    booking_status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending'
                )
            ");

            $stmt->execute([
                $bookingReference,
                $customerId,
                $old['customer_name'],
                $old['customer_mobile'],
                $old['customer_email'] ?: null,
                $providerId,
                $old['vehicle_type'],
                $old['vehicle_registration_number'] ?: null,
                $old['breakdown_description'],
                $old['assistance_type'],
                $old['breakdown_address'],
                $latitude,
                $longitude,
                $old['booking_date'],
                $old['booking_time'],
                $old['additional_notes'] ?: null
            ]);

            header(
                'Location: ' . BASE_URL .
                '/booking-confirmation.php?ref=' .
                urlencode($bookingReference)
            );
            exit;

        } catch (PDOException $e) {
            error_log('RoadRescue booking error: ' . $e->getMessage());
            $errors[] = 'Unable to submit your booking. Please try again.';
        }
    }
}

$pageTitle = 'Book Assistance';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

function booking_value($key, $default = '') {
    global $old;
    return e($old[$key] ?? $default);
}
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">

<section class="booking-page">
    <div class="container">

        <div class="booking-heading">
            <span class="booking-label">ROADRESCUE BOOKING</span>
            <h1>Request Breakdown Assistance</h1>
            <p>Complete the details below to request assistance from your selected provider.</p>
        </div>

        <?php if ($errors): ?>
            <div class="booking-alert">
                <strong>Please correct the following:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="booking-layout">

            <div class="booking-form-card">

                <form method="POST" action="" id="bookingForm">

                    <input type="hidden" name="csrf_token"
                           value="<?= e(customer_csrf_token()) ?>">

                    <input type="hidden" name="breakdown_latitude"
                           id="breakdown_latitude"
                           value="<?= booking_value('breakdown_latitude') ?>">

                    <input type="hidden" name="breakdown_longitude"
                           id="breakdown_longitude"
                           value="<?= booking_value('breakdown_longitude') ?>">

                    <div class="booking-section">
                        <h3><span>01</span> Customer Information</h3>

                        <div class="booking-grid">

                            <div class="form-group">
                                <label>Full Name *</label>
                                <input type="text" name="customer_name"
                                       maxlength="150" required
                                       value="<?= booking_value('customer_name', $customerName) ?>"
                                       placeholder="Enter your full name">
                            </div>

                            <div class="form-group">
                                <label>Mobile Number *</label>
                                <input type="tel" name="customer_mobile"
                                       maxlength="20" required
                                       value="<?= booking_value('customer_mobile', $customerMobile) ?>"
                                       placeholder="Enter mobile number">
                            </div>

                            <div class="form-group full-width">
                                <label>Email Address</label>
                                <input type="email" name="customer_email"
                                       maxlength="150"
                                       value="<?= booking_value('customer_email', $customerEmail) ?>"
                                       placeholder="Enter email address">
                            </div>

                        </div>
                    </div>

                    <div class="booking-section">
                        <h3><span>02</span> Vehicle Information</h3>

                        <div class="booking-grid">

                            <div class="form-group">
                                <label>Vehicle Type *</label>
                                <select name="vehicle_type" required>
                                    <option value="">Select vehicle</option>
                                    <?php
                                    $vehicleTypes = [
                                        'Car', 'Van', 'SUV', 'Motorcycle',
                                        'Three Wheeler', 'Pickup', 'Truck',
                                        'Bus', 'Other'
                                    ];
                                    foreach ($vehicleTypes as $type):
                                    ?>
                                        <option value="<?= e($type) ?>"
                                            <?= ($old['vehicle_type'] ?? '') === $type ? 'selected' : '' ?>>
                                            <?= e($type) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Vehicle Registration Number</label>
                                <input type="text"
                                       name="vehicle_registration_number"
                                       maxlength="50"
                                       value="<?= booking_value('vehicle_registration_number') ?>"
                                       placeholder="Example: ABC-1234">
                            </div>

                        </div>
                    </div>

                    <div class="booking-section">
                        <h3><span>03</span> Breakdown Information</h3>

                        <div class="booking-grid">

                            <div class="form-group full-width">
                                <label>Required Assistance *</label>
                                <select name="assistance_type" required>
                                    <option value="">Select assistance service</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?= e($service['service_name']) ?>"
                                            <?= ($old['assistance_type'] ?? '') === $service['service_name'] ? 'selected' : '' ?>>
                                            <?= e($service['service_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label>Describe the Breakdown *</label>
                                <textarea name="breakdown_description"
                                          rows="4" required
                                          placeholder="Explain what happened to your vehicle..."><?= booking_value('breakdown_description') ?></textarea>
                            </div>

                        </div>
                    </div>

                    <div class="booking-section">
                        <h3><span>04</span> Breakdown Location</h3>

                        <div class="form-group">
                            <label>Breakdown Address *</label>
                            <textarea name="breakdown_address"
                                      id="breakdown_address"
                                      rows="3" required
                                      placeholder="Enter the location where your vehicle needs assistance"><?= booking_value('breakdown_address') ?></textarea>
                        </div>

                        <div class="map-instructions">
                            Select your breakdown location on the map, or use your current location.
                        </div>

                        <div class="map-buttons">
                            <button type="button" id="useCurrentLocation" class="map-action">
                                <span>◎</span> Use My Current Location
                            </button>
                            <button type="button" id="clearLocation" class="map-clear">
                                Clear Location
                            </button>
                        </div>

                        <div id="bookingMap"></div>
                        <p id="locationStatus" class="location-status">
                            No map location selected.
                        </p>
                    </div>

                    <div class="booking-section">
                        <h3><span>05</span> Preferred Booking Time</h3>

                        <div class="booking-grid">

                            <div class="form-group">
                                <label>Preferred Date *</label>
                                <input type="date" name="booking_date"
                                       min="<?= date('Y-m-d') ?>" required
                                       value="<?= booking_value('booking_date') ?>">
                            </div>

                            <div class="form-group">
                                <label>Preferred Time *</label>
                                <input type="time" name="booking_time"
                                       required
                                       value="<?= booking_value('booking_time') ?>">
                            </div>

                            <div class="form-group full-width">
                                <label>Additional Notes</label>
                                <textarea name="additional_notes"
                                          rows="3"
                                          placeholder="Any additional information for the service provider..."><?= booking_value('additional_notes') ?></textarea>
                            </div>

                        </div>
                    </div>

                    <div class="booking-submit-area">
                        <p>Please check your information before submitting your booking.</p>
                        <button type="submit" class="submit-booking-btn">
                            Submit Booking <span>→</span>
                        </button>
                    </div>

                </form>
            </div>

            <aside class="booking-provider-card">
                <div class="provider-card-top">
                    <span>SELECTED PROVIDER</span>
                    <div class="provider-verified">✓ Verified Provider</div>
                </div>

                <h3><?= e($provider['business_name']) ?></h3>

                <p><?= e($provider['address']) ?></p>

                <?php if (!empty($provider['city'])): ?>
                    <div class="provider-location">
                        <?= e($provider['city']) ?>
                        <?= !empty($provider['district']) ? ', ' . e($provider['district']) : '' ?>
                    </div>
                <?php endif; ?>

                <div class="provider-contact">
                    <span>Contact Number</span>
                    <strong><?= e($provider['contact_number']) ?></strong>
                </div>

                <a class="provider-call-btn"
                   href="tel:<?= e($provider['contact_number']) ?>">
                    Call Provider
                </a>

                <div class="booking-reminder">
                    <strong>Important</strong>
                    <p>Your booking will initially be marked as pending. The provider or administrator must confirm it.</p>
                </div>

            </aside>

        </div>
    </div>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= BASE_URL ?>/assets/js/booking.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
