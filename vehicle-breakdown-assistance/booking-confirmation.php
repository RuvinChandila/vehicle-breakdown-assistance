
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
}

$reference = trim($_GET['ref'] ?? '');

if ($reference === '') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        b.*,
        sp.business_name,
        sp.contact_number,
        sp.address AS provider_address
    FROM bookings b
    INNER JOIN service_providers sp ON sp.id = b.provider_id
    WHERE b.booking_reference = ?
    LIMIT 1
");
$stmt->execute([$reference]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

// A booking owned by a registered customer is private to that customer.
// Guest bookings are viewable by reference (shown right after booking) or
// via the booking-status page (reference + mobile number).
if (
    !empty($booking['customer_id']) &&
    (!customer_logged_in() ||
        (int)$booking['customer_id'] !== (int)current_customer_id())
) {
    http_response_code(403);
    exit('Please log in to view this booking.');
}

$pageTitle = 'Booking Confirmation';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">

<section class="booking-page">
    <div class="container">

        <div class="booking-form-card" style="max-width: 760px; margin: 0 auto;">

            <div style="text-align:center; padding: 25px 0;">

                <div style="
                    width:75px;
                    height:75px;
                    margin:0 auto 20px;
                    background:#e8f8f0;
                    color:#16845b;
                    border-radius:50%;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    font-size:35px;
                    font-weight:bold;
                ">✓</div>

                <span class="booking-label">BOOKING RECEIVED</span>

                <h1 style="color:#172033; font-size:30px; font-weight:800; margin-top:15px;">
                    Your Request Has Been Submitted!
                </h1>

                <p style="color:#748094;">
                    Your breakdown assistance request has been successfully submitted.
                </p>

            </div>

            <div style="
                background:#f5f7fb;
                padding:22px;
                border-radius:12px;
                text-align:center;
                margin:20px 0 30px;
            ">
                <p style="color:#748094; font-size:12px; font-weight:700;">
                    YOUR BOOKING REFERENCE
                </p>

                <h2 style="color:#e63946; font-weight:900; letter-spacing:2px;">
                    <?= e($booking['booking_reference']) ?>
                </h2>

                <p style="font-size:12px; color:#748094; margin:0;">
                    Keep this reference number to check your booking.
                </p>
            </div>

            <h3 style="font-weight:800; color:#172033; margin-bottom:18px;">
                Booking Information
            </h3>

            <table class="table">
                <tr>
                    <th>Provider</th>
                    <td><?= e($booking['business_name']) ?></td>
                </tr>
                <tr>
                    <th>Customer</th>
                    <td><?= e($booking['customer_name']) ?></td>
                </tr>
                <tr>
                    <th>Mobile</th>
                    <td><?= e($booking['customer_mobile']) ?></td>
                </tr>
                <tr>
                    <th>Vehicle</th>
                    <td><?= e($booking['vehicle_type']) ?></td>
                </tr>
                <tr>
                    <th>Assistance</th>
                    <td><?= e($booking['assistance_type']) ?></td>
                </tr>
                <tr>
                    <th>Breakdown Location</th>
                    <td><?= e($booking['breakdown_address']) ?></td>
                </tr>
                <tr>
                    <th>Preferred Date</th>
                    <td><?= e($booking['booking_date']) ?></td>
                </tr>
                <tr>
                    <th>Preferred Time</th>
                    <td><?= e(substr($booking['booking_time'], 0, 5)) ?></td>
                </tr>
                <tr>
                    <th>Booking Status</th>
                    <td>
                        <span class="badge bg-warning text-dark">
                            <?= e(ucwords(str_replace('_', ' ', $booking['booking_status']))) ?>
                        </span>
                    </td>
                </tr>
            </table>

            <div class="booking-reminder">
                <strong>What happens next?</strong>
                <p>
                    Your request is currently pending. The service provider or administrator
                    will review your request and update its status.
                </p>
                <p>
                    You can contact the provider directly at
                    <strong><?= e($booking['contact_number']) ?></strong>.
                </p>
            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:25px;">
                <a href="<?= BASE_URL ?>/index.php"
                   class="provider-call-btn" style="flex:1;">
                    Back to Homepage
                </a>

                <?php if (customer_logged_in()): ?>
                    <a href="<?= BASE_URL ?>/my-bookings.php"
                       class="provider-call-btn"
                       style="flex:1; background:#e63946;">
                        My Bookings
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
