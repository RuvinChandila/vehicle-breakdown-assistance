<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$allowedStatuses = [
    'pending',
    'confirmed',
    'rejected',
    'in_progress',
    'completed',
    'cancelled'
];

function booking_status_class($status)
{
    $allowed = [
        'pending',
        'confirmed',
        'rejected',
        'in_progress',
        'completed',
        'cancelled'
    ];

    return in_array($status, $allowed, true)
        ? 'status-' . $status
        : 'status-pending';
}

function valid_booking_date($date)
{
    if ($date === '') {
        return '';
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    return ($dateObject && $dateObject->format('Y-m-d') === $date)
        ? $date
        : '';
}

$dateFrom = valid_booking_date($dateFrom);
$dateTo = valid_booking_date($dateTo);

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(
        b.booking_reference LIKE ?
        OR b.customer_name LIKE ?
        OR b.customer_mobile LIKE ?
        OR b.customer_email LIKE ?
        OR sp.business_name LIKE ?
        OR b.assistance_type LIKE ?
    )";

    $term = '%' . $search . '%';

    for ($i = 0; $i < 6; $i++) {
        $params[] = $term;
    }
}

if ($status !== '') {
    $where[] = "b.booking_status = ?";
    $params[] = $status;
}

if ($dateFrom !== '') {
    $where[] = "b.booking_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo !== '') {
    $where[] = "b.booking_date <= ?";
    $params[] = $dateTo;
}

$sql = "
    SELECT
        b.id,
        b.booking_reference,
        b.customer_name,
        b.customer_mobile,
        b.provider_id,
        b.booking_date,
        b.booking_time,
        b.assistance_type,
        b.booking_status,
        b.created_at,
        sp.business_name
    FROM bookings b
    LEFT JOIN service_providers sp
        ON sp.id = b.provider_id
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= "
    ORDER BY
        CASE b.booking_status
            WHEN 'pending' THEN 1
            WHEN 'confirmed' THEN 2
            WHEN 'in_progress' THEN 3
            WHEN 'completed' THEN 4
            WHEN 'rejected' THEN 5
            WHEN 'cancelled' THEN 6
            ELSE 7
        END,
        b.booking_date DESC,
        b.booking_time DESC,
        b.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalBookings = count($bookings);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Management | RoadRescue Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin.css">

    <style>
        .provider-page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .provider-page-heading h1 {
            color: #172033;
            font-size: 24px;
            font-weight: 850;
            margin-bottom: 6px;
        }

        .provider-page-heading p {
            color: #8792a5;
            font-size: 13px;
            margin-bottom: 0;
        }

        .provider-add-btn {
            background: #e63946;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
            display: inline-block;
        }

        .provider-add-btn:hover {
            background: #c92e3a;
            color: #fff;
        }

        .provider-filter {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .provider-filter .form-control,
        .provider-filter .form-select {
            min-height: 42px;
            font-size: 12px;
        }

        .provider-action-links {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
        }

        .provider-action-links a {
            font-size: 11px;
            font-weight: 750;
            text-decoration: none;
        }

        .provider-name {
            color: #172033;
            font-weight: 800;
        }

        .provider-subtext {
            color: #929bad;
            font-size: 10px;
            margin-top: 4px;
        }

        .booking-reference {
            color: #172033;
            font-weight: 850;
            font-size: 12px;
        }

        .booking-table td {
            vertical-align: middle;
        }

        @media (max-width: 768px) {
            .provider-page-heading {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="admin-main">

        <header class="admin-topbar">

            <div class="d-flex align-items-center gap-3">
                <button type="button"
                        class="admin-mobile-toggle"
                        id="adminMenuToggle">☰</button>

                <div class="admin-topbar-title">
                    Booking Management
                </div>
            </div>

            <div class="admin-topbar-right">
                <span>
                    <span class="admin-status-dot"></span>
                    System Online
                </span>

                <strong>
                    <?= e($_SESSION['admin_username'] ?? 'Administrator') ?>
                </strong>
            </div>

        </header>

        <div class="admin-content">

            <div class="provider-page-heading">

                <div>
                    <h1>Bookings</h1>
                    <p>View and manage customer breakdown assistance bookings.</p>
                </div>

            </div>

            <?php if (!empty($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?= e($_GET['success']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <?= e($_GET['error']) ?>
                </div>
            <?php endif; ?>

            <!-- FILTERS -->

            <div class="provider-filter">

                <form method="GET" action="">

                    <div class="row g-3 align-items-end">

                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small fw-bold">
                                Search Bookings
                            </label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Reference, customer, provider..."
                                value="<?= e($search) ?>"
                            >
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small fw-bold">
                                Booking Status
                            </label>

                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>

                                <?php foreach ($allowedStatuses as $bookingStatus): ?>
                                    <option
                                        value="<?= e($bookingStatus) ?>"
                                        <?= $status === $bookingStatus ? 'selected' : '' ?>
                                    >
                                        <?= e(ucwords(str_replace('_', ' ', $bookingStatus))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small fw-bold">
                                Date From
                            </label>

                            <input
                                type="date"
                                name="date_from"
                                class="form-control"
                                value="<?= e($dateFrom) ?>"
                            >
                        </div>

                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small fw-bold">
                                Date To
                            </label>

                            <input
                                type="date"
                                name="date_to"
                                class="form-control"
                                value="<?= e($dateTo) ?>"
                            >
                        </div>

                        <div class="col-lg-2 col-md-12 d-flex gap-2">

                            <button type="submit"
                                    class="btn btn-danger w-100"
                                    style="font-size:12px;font-weight:800;">
                                Search
                            </button>

                            <a href="index.php"
                               class="btn btn-light border w-100"
                               style="font-size:12px;font-weight:800;">
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

            </div>

            <!-- BOOKINGS TABLE -->

            <div class="admin-panel">

                <div class="admin-panel-header d-flex justify-content-between align-items-center">

                    <div>
                        <h5 class="mb-1">Registered Bookings</h5>
                        <p class="mb-0 small text-muted">
                            Customer assistance requests
                        </p>
                    </div>

                    <span class="admin-badge status-confirmed">
                        <?= number_format($totalBookings) ?> Found
                    </span>

                </div>

                <div class="admin-panel-body p-0">

                    <?php if (!empty($bookings)): ?>

                        <div class="admin-table-wrap">

                            <table class="admin-table booking-table">

                                <thead>
                                    <tr>
                                        <th>Booking Reference</th>
                                        <th>Customer</th>
                                        <th>Service Provider</th>
                                        <th>Assistance</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($bookings as $booking): ?>

                                        <tr>

                                            <td>
                                                <div class="booking-reference">
                                                    <?= e($booking['booking_reference']) ?>
                                                </div>

                                                <div class="provider-subtext">
                                                    ID #<?= (int)$booking['id'] ?>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="provider-name">
                                                    <?= e($booking['customer_name']) ?>
                                                </div>

                                                <div class="provider-subtext">
                                                    <?= e($booking['customer_mobile']) ?>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="provider-name">
                                                    <?= e($booking['business_name'] ?: 'Provider unavailable') ?>
                                                </div>

                                                <div class="provider-subtext">
                                                    Provider #<?= (int)$booking['provider_id'] ?>
                                                </div>
                                            </td>

                                            <td>
                                                <?= e($booking['assistance_type']) ?>
                                            </td>

                                            <td>
                                                <div class="provider-name">
                                                    <?= e(date('d M Y', strtotime($booking['booking_date']))) ?>
                                                </div>

                                                <div class="provider-subtext">
                                                    <?= e(date('h:i A', strtotime($booking['booking_time']))) ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="admin-badge <?= e(booking_status_class($booking['booking_status'])) ?>">
                                                    <?= e(ucwords(str_replace('_', ' ', $booking['booking_status']))) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div class="provider-action-links">
                                                    <a href="<?= BASE_URL ?>/admin/bookings/view.php?id=<?= (int)$booking['id'] ?>"
                                                       style="color:#e63946;">
                                                        View Details
                                                    </a>
                                                </div>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="admin-empty">
                            <h6>No bookings found</h6>
                            <p>
                                There are no bookings matching your search criteria.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </main>

</div>

<script>
    const menuToggle = document.getElementById('adminMenuToggle');
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('adminOverlay');

    if (menuToggle && sidebar && overlay) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });

        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
</script>

</body>
</html>