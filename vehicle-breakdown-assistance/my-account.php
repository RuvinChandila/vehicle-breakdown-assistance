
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
        COUNT(*) AS total_bookings,
        SUM(booking_status = 'pending') AS pending_bookings,
        SUM(booking_status = 'confirmed') AS confirmed_bookings,
        SUM(booking_status = 'completed') AS completed_bookings
    FROM bookings
    WHERE customer_id = :customer_id
");

$stmt->execute([':customer_id' => $customerId]);

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT
        booking_reference,
        vehicle_type,
        booking_status,
        booking_date,
        booking_time
    FROM bookings
    WHERE customer_id = :customer_id
    ORDER BY created_at DESC
    LIMIT 5
");

$stmt->execute([':customer_id' => $customerId]);

$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Account';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

?>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <span class="section-label">CUSTOMER ACCOUNT</span>

            <h2 class="fw-bold">
                Welcome, <?= e($_SESSION['customer_name']) ?>!
            </h2>

            <p class="text-muted mb-0">
                Manage your vehicle assistance bookings.
            </p>

        </div>

        <form action="<?= BASE_URL ?>/logout.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(customer_csrf_token()) ?>"
            >

            <button class="btn btn-outline-danger">

                <i class="bi bi-box-arrow-right me-2"></i>
                Logout

            </button>

        </form>

    </div>

    <div class="row g-4 mb-5">

        <?php

        $cards = [
            [
                'Total Bookings',
                $stats['total_bookings'] ?? 0,
                'bi-calendar-check',
                'primary'
            ],
            [
                'Pending Bookings',
                $stats['pending_bookings'] ?? 0,
                'bi-clock-history',
                'warning'
            ],
            [
                'Confirmed Bookings',
                $stats['confirmed_bookings'] ?? 0,
                'bi-check-circle',
                'success'
            ],
            [
                'Completed Bookings',
                $stats['completed_bookings'] ?? 0,
                'bi-clipboard-check',
                'info'
            ]
        ];

        foreach ($cards as $card):

        ?>

            <div class="col-sm-6 col-lg-3">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-4">

                        <i class="bi <?= e($card[2]) ?> fs-3 text-<?= e($card[3]) ?>"></i>

                        <h3 class="fw-bold mt-3">
                            <?= (int)($card[1] ?? 0) ?>
                        </h3>

                        <p class="text-muted mb-0">
                            <?= e($card[0]) ?>
                        </p>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <h5 class="fw-bold mb-0">Recent Bookings</h5>

                <a href="<?= BASE_URL ?>/my-bookings.php"
                   class="btn btn-outline-primary btn-sm">

                    View All

                </a>

            </div>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>
                            <th>Reference</th>
                            <th>Vehicle</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($recentBookings)): ?>

                            <tr>

                                <td colspan="4" class="text-center py-4">

                                    <i class="bi bi-calendar-x fs-2 text-muted"></i>

                                    <p class="mt-2 mb-0">
                                        You haven't made any bookings yet.
                                    </p>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($recentBookings as $booking): ?>

                                <tr>

                                    <td>
                                        <strong><?= e($booking['booking_reference']) ?></strong>
                                    </td>

                                    <td><?= e($booking['vehicle_type']) ?></td>

                                    <td>
                                        <?= e($booking['booking_date']) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= e(ucwords(str_replace('_', ' ', $booking['booking_status']))) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <div class="mt-4">

        <a href="<?= BASE_URL ?>/find-providers.php"
           class="btn btn-warning">

            <i class="bi bi-geo-alt me-2"></i>
            Find Nearby Assistance

        </a>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
