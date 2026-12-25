<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
    $pdo = $conn;
}

require_customer();

$customerId = current_customer_id();

$stmt = $pdo->prepare("
    SELECT
        b.*,
        sp.business_name,
        sp.contact_number,
        sp.address AS provider_address
    FROM bookings b
    LEFT JOIN service_providers sp
        ON b.provider_id = sp.id
    WHERE b.customer_id = :customer_id
    ORDER BY b.created_at DESC
");

$stmt->execute([
    ':customer_id' => $customerId
]);

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Bookings';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$statusColors = [
    'pending' => 'warning',
    'confirmed' => 'primary',
    'rejected' => 'danger',
    'in_progress' => 'info',
    'completed' => 'success',
    'cancelled' => 'secondary'
];

?>

<div class="container py-5">

    <div class="mb-4">

        <span class="section-label">CUSTOMER ACCOUNT</span>

        <h2 class="fw-bold">My Bookings</h2>

        <p class="text-muted">
            View your vehicle assistance booking history.
        </p>

    </div>

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>
                            <th>Booking Reference</th>
                            <th>Service Provider</th>
                            <th>Vehicle</th>
                            <th>Booking Date</th>
                            <th>Status</th>
                            <th>Contact &amp; Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($bookings)): ?>

                            <tr>

                                <td colspan="6" class="text-center py-5">

                                    <i class="bi bi-calendar-x fs-1 text-muted"></i>

                                    <h5 class="mt-3">No bookings found</h5>

                                    <p class="text-muted">
                                        You have not submitted any assistance requests.
                                    </p>

                                    <a href="<?= BASE_URL ?>/find-providers.php"
                                       class="btn btn-warning">

                                        Find Assistance

                                    </a>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($bookings as $booking): ?>

                                <?php

                                $reviewCheck = $pdo->prepare("
                                    SELECT id
                                    FROM reviews
                                    WHERE booking_id = ?
                                      AND customer_id = ?
                                    LIMIT 1
                                ");

                                $reviewCheck->execute([
                                    $booking['id'],
                                    current_customer_id()
                                ]);

                                $hasReview = (bool)$reviewCheck->fetchColumn();

                                $status = strtolower($booking['booking_status']);

                                $color = $statusColors[$status] ?? 'secondary';

                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= e($booking['booking_reference']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e($booking['business_name'] ?? 'Provider unavailable') ?>
                                    </td>

                                    <td>
                                        <?= e($booking['vehicle_type']) ?>
                                    </td>

                                    <td>
                                        <?= e($booking['booking_date']) ?>
                                        <br>
                                        <small class="text-muted">
                                            <?= e($booking['booking_time']) ?>
                                        </small>
                                    </td>

                                    <td>

                                        <span class="badge text-bg-<?= e($color) ?>">
                                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <div class="d-flex flex-wrap align-items-center gap-2">

                                            <?php if (!empty($booking['contact_number'])): ?>

                                                <a href="tel:<?= e($booking['contact_number']) ?>"
                                                   class="btn btn-sm btn-outline-success">

                                                    <i class="bi bi-telephone"></i>

                                                </a>

                                            <?php else: ?>

                                                <span class="text-muted">N/A</span>

                                            <?php endif; ?>

                                            <?php if ($booking['booking_status'] === 'completed'): ?>

                                                <?php if (!$hasReview): ?>

                                                    <a href="<?= BASE_URL ?>/review.php?booking_id=<?= (int)$booking['id'] ?>"
                                                       class="btn btn-danger btn-sm">
                                                        ★ Write a Review
                                                    </a>

                                                <?php else: ?>

                                                    <button type="button" class="btn btn-outline-success btn-sm" disabled>
                                                        ✓ Review Submitted
                                                    </button>

                                                <?php endif; ?>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
