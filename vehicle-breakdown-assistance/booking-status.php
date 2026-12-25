<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$booking = null;
$history = [];
$error = '';
$reference = '';
$mobile = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $reference = strtoupper(trim($_POST['booking_reference'] ?? ''));
    $mobile = normalize_mobile($_POST['customer_mobile'] ?? '');

    if (!verify_customer_csrf()) {

        $error = 'Your session has expired. Please refresh the page.';

    } elseif ($reference === '' || $mobile === '') {

        $error = 'Enter your booking reference and mobile number.';

    } elseif (login_blocked($pdo, 'status', $reference, 10, 15)) {

        $error = 'Too many attempts. Please try again in 15 minutes.';

    } else {

        $stmt = $pdo->prepare("
            SELECT b.*, sp.business_name, sp.contact_number
            FROM bookings b
            INNER JOIN service_providers sp ON sp.id = b.provider_id
            WHERE b.booking_reference = ?
            LIMIT 1
        ");
        $stmt->execute([$reference]);
        $found = $stmt->fetch(PDO::FETCH_ASSOC);

        // Both the reference and the mobile number used for the booking must match.
        if (
            $found &&
            hash_equals(
                normalize_mobile($found['customer_mobile']),
                $mobile
            )
        ) {
            $booking = $found;

            $stmt = $pdo->prepare("
                SELECT old_status, new_status, changed_at
                FROM booking_status_history
                WHERE booking_id = ?
                ORDER BY changed_at ASC, id ASC
            ");
            $stmt->execute([$booking['id']]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

            login_cleared($pdo, 'status', $reference);

        } else {

            login_failed($pdo, 'status', $reference);
            $error = 'No booking found for that reference and mobile number.';
        }
    }
}

$statusColors = [
    'pending' => 'warning',
    'confirmed' => 'primary',
    'rejected' => 'danger',
    'in_progress' => 'info',
    'completed' => 'success',
    'cancelled' => 'secondary'
];

$pageTitle = 'Track Your Booking';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
    <div class="container" style="max-width: 640px;">

        <h1 class="h3 fw-bold mb-2">Track Your Booking</h1>

        <p class="text-secondary mb-4">
            Enter the booking reference you received and the mobile number
            you used when booking. No account is needed.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="card card-body shadow-sm border-0 mb-4">

            <input type="hidden" name="csrf_token"
                   value="<?= e(customer_csrf_token()) ?>">

            <div class="mb-3">
                <label class="form-label" for="booking_reference">Booking reference</label>
                <input type="text" class="form-control" id="booking_reference"
                       name="booking_reference" maxlength="30"
                       placeholder="RR-XXXXXXXXXX"
                       value="<?= e($reference) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label" for="customer_mobile">Mobile number</label>
                <input type="tel" class="form-control" id="customer_mobile"
                       name="customer_mobile" maxlength="20"
                       placeholder="0771234567"
                       value="<?= e($mobile) ?>" required>
            </div>

            <button type="submit" class="btn btn-warning fw-bold">
                Check Status
            </button>
        </form>

        <?php if ($booking): ?>

            <div class="card shadow-sm border-0">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <small class="text-secondary">Reference</small>
                            <div class="fw-bold"><?= e($booking['booking_reference']) ?></div>
                        </div>

                        <span class="badge text-bg-<?= e($statusColors[$booking['booking_status']] ?? 'secondary') ?>">
                            <?= e(ucwords(str_replace('_', ' ', $booking['booking_status']))) ?>
                        </span>
                    </div>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Provider</dt>
                        <dd class="col-sm-8">
                            <?= e($booking['business_name']) ?>
                            (<a href="tel:<?= e($booking['contact_number']) ?>"><?= e($booking['contact_number']) ?></a>)
                        </dd>

                        <dt class="col-sm-4">Service</dt>
                        <dd class="col-sm-8"><?= e($booking['assistance_type']) ?></dd>

                        <dt class="col-sm-4">Vehicle</dt>
                        <dd class="col-sm-8"><?= e($booking['vehicle_type']) ?></dd>

                        <dt class="col-sm-4">Requested for</dt>
                        <dd class="col-sm-8">
                            <?= e(date('d M Y', strtotime($booking['booking_date']))) ?>
                            at <?= e(date('h:i A', strtotime($booking['booking_time']))) ?>
                        </dd>

                        <dt class="col-sm-4">Location</dt>
                        <dd class="col-sm-8"><?= e($booking['breakdown_address']) ?></dd>
                    </dl>

                    <?php if ($history): ?>
                        <hr>
                        <h2 class="h6 fw-bold">Status history</h2>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($history as $h): ?>
                                <li class="small mb-1">
                                    <?= e(date('d M Y, h:i A', strtotime($h['changed_at']))) ?> —
                                    <?= e(ucwords(str_replace('_', ' ', (string)$h['old_status']))) ?>
                                    &rarr;
                                    <strong><?= e(ucwords(str_replace('_', ' ', $h['new_status']))) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($booking['booking_status'] === 'completed' && customer_logged_in()
                        && (int)$booking['customer_id'] === (int)current_customer_id()): ?>
                        <a class="btn btn-outline-warning mt-3"
                           href="<?= BASE_URL ?>/review.php?booking_id=<?= (int)$booking['id'] ?>">
                            Leave a review
                        </a>
                    <?php endif; ?>

                </div>
            </div>

        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
