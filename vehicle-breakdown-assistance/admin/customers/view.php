<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customerId || $customerId < 1) {
    header('Location: index.php?error=' . urlencode('Invalid customer ID.'));
    exit;
}

// Get customer information.
$stmt = $pdo->prepare("
    SELECT
        id,
        full_name,
        mobile_number,
        email,
        status,
        created_at
    FROM customers
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$customerId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    http_response_code(404);
    exit('Customer not found.');
}

// Get this customer's booking history.
$bookingStmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_reference,
        b.booking_date,
        b.booking_time,
        b.assistance_type,
        b.vehicle_type,
        b.booking_status,
        sp.business_name
    FROM bookings b
    LEFT JOIN service_providers sp
        ON sp.id = b.provider_id
    WHERE b.customer_id = ?
    ORDER BY b.created_at DESC, b.id DESC
");

$bookingStmt->execute([$customerId]);
$bookings = $bookingStmt->fetchAll(PDO::FETCH_ASSOC);

$totalBookings = count($bookings);

$completedBookings = 0;
$pendingBookings = 0;

foreach ($bookings as $booking) {
    if ($booking['booking_status'] === 'completed') {
        $completedBookings++;
    }

    if ($booking['booking_status'] === 'pending') {
        $pendingBookings++;
    }
}

function customer_view_status_class($status)
{
    $allowed = [
        'pending',
        'confirmed',
        'rejected',
        'in_progress',
        'completed',
        'cancelled',
        'active',
        'inactive'
    ];

    return in_array($status, $allowed, true)
        ? 'status-' . $status
        : 'status-pending';
}

function customer_view_status_label($status)
{
    return ucwords(str_replace('_', ' ', $status));
}

$initial = strtoupper(mb_substr(trim($customer['full_name']), 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Details | RoadRescue Admin</title>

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

        .customer-profile {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .customer-profile-avatar {
            width: 65px;
            height: 65px;
            min-width: 65px;
            border-radius: 16px;
            background: #fff0f1;
            color: #e63946;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 850;
        }

        .customer-profile-name {
            color: #172033;
            font-size: 18px;
            font-weight: 850;
            margin-bottom: 5px;
        }

        .customer-profile-id {
            color: #929bad;
            font-size: 11px;
        }

        .customer-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .customer-detail-item {
            padding-bottom: 13px;
            border-bottom: 1px solid #edf0f4;
            min-width: 0;
        }

        .customer-detail-label {
            display: block;
            color: #929bad;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 6px;
        }

        .customer-detail-value {
            color: #172033;
            font-size: 13px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .customer-detail-value a {
            color: #e63946;
            text-decoration: none;
        }

        .customer-stat {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 17px;
            height: 100%;
        }

        .customer-stat-label {
            color: #929bad;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .customer-stat-value {
            color: #172033;
            font-size: 23px;
            font-weight: 850;
        }

        .customer-booking-table td {
            vertical-align: middle;
            font-size: 12px;
        }

        .customer-booking-reference {
            color: #172033;
            font-weight: 850;
        }

        .customer-booking-subtext {
            color: #929bad;
            font-size: 10px;
            margin-top: 4px;
        }

        .customer-panel {
            margin-bottom: 20px;
        }

        .customer-panel .admin-panel-header h5 {
            color: #172033;
            font-size: 14px;
            font-weight: 850;
            margin: 0;
        }

        @media (max-width: 768px) {
            .customer-detail-grid {
                grid-template-columns: 1fr;
            }

            .customer-profile {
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
                    Customer Details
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
                    <h1>Customer Details</h1>
                    <p>View customer information and booking activity.</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/customers/index.php"
                   class="provider-add-btn">
                    ← Back to Customers
                </a>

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

            <!-- CUSTOMER PROFILE -->

            <div class="admin-panel customer-panel">

                <div class="admin-panel-body p-4">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                        <div class="customer-profile">

                            <div class="customer-profile-avatar">
                                <?= e($initial) ?>
                            </div>

                            <div>
                                <div class="customer-profile-name">
                                    <?= e($customer['full_name']) ?>
                                </div>

                                <div class="customer-profile-id">
                                    Customer ID #<?= (int)$customer['id'] ?>
                                </div>

                                <div class="mt-2">
                                    <span class="admin-badge <?= e(customer_view_status_class($customer['status'])) ?>">
                                        <?= e(ucfirst($customer['status'])) ?> Account
                                    </span>
                                </div>
                            </div>

                        </div>

                        <div>
                            <?php if ($customer['status'] === 'active'): ?>
                                <form method="POST"
                                      action="<?= BASE_URL ?>/admin/customers/action.php"
                                      onsubmit="return confirm('Are you sure you want to deactivate this customer account?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden" name="customer_id"
                                           value="<?= (int)$customer['id'] ?>">

                                    <input type="hidden" name="action"
                                           value="deactivate">

                                    <button type="submit"
                                            class="btn btn-outline-danger btn-sm fw-bold">
                                        Deactivate Account
                                    </button>

                                </form>
                            <?php else: ?>
                                <form method="POST"
                                      action="<?= BASE_URL ?>/admin/customers/action.php"
                                      onsubmit="return confirm('Are you sure you want to activate this customer account?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden" name="customer_id"
                                           value="<?= (int)$customer['id'] ?>">

                                    <input type="hidden" name="action"
                                           value="activate">

                                    <button type="submit"
                                            class="btn btn-success btn-sm fw-bold">
                                        Activate Account
                                    </button>

                                </form>
                            <?php endif; ?>
                        </div>

                    </div>

                </div>

            </div>

            <!-- CUSTOMER STATISTICS -->

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="customer-stat">
                        <div class="customer-stat-label">
                            Total Bookings
                        </div>
                        <div class="customer-stat-value">
                            <?= number_format($totalBookings) ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="customer-stat">
                        <div class="customer-stat-label">
                            Completed Bookings
                        </div>
                        <div class="customer-stat-value">
                            <?= number_format($completedBookings) ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="customer-stat">
                        <div class="customer-stat-label">
                            Pending Bookings
                        </div>
                        <div class="customer-stat-value">
                            <?= number_format($pendingBookings) ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- CUSTOMER INFORMATION -->

            <div class="admin-panel customer-panel">

                <div class="admin-panel-header">
                    <h5>Customer Information</h5>
                </div>

                <div class="admin-panel-body">

                    <div class="customer-detail-grid">

                        <div class="customer-detail-item">
                            <span class="customer-detail-label">
                                Full Name
                            </span>

                            <div class="customer-detail-value">
                                <?= e($customer['full_name']) ?>
                            </div>
                        </div>

                        <div class="customer-detail-item">
                            <span class="customer-detail-label">
                                Customer ID
                            </span>

                            <div class="customer-detail-value">
                                #<?= (int)$customer['id'] ?>
                            </div>
                        </div>

                        <div class="customer-detail-item">
                            <span class="customer-detail-label">
                                Mobile Number
                            </span>

                            <div class="customer-detail-value">
                                <a href="tel:<?= e($customer['mobile_number']) ?>">
                                    <?= e($customer['mobile_number']) ?>
                                </a>
                            </div>
                        </div>

                        <div class="customer-detail-item">
                            <span class="customer-detail-label">
                                Email Address
                            </span>

                            <div class="customer-detail-value">
                                <a href="mailto:<?= e($customer['email']) ?>">
                                    <?= e($customer['email']) ?>
                                </a>
                            </div>
                        </div>

                        <div class="customer-detail-item">
                            <span class="customer-detail-label">
                                Account Status
                            </span>

                            <div class="customer-detail-value">
                                <?= e(ucfirst($customer['status'])) ?>
                            </div>
                        </div>

                        <div class="customer-detail-item">
                            <span class="customer-detail-label">
                                Registration Date
                            </span>

                            <div class="customer-detail-value">
                                <?= !empty($customer['created_at'])
                                    ? e(date('d F Y, h:i A', strtotime($customer['created_at'])))
                                    : 'Not available' ?>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- BOOKING HISTORY -->

            <div class="admin-panel customer-panel">

                <div class="admin-panel-header d-flex justify-content-between align-items-center">

                    <div>
                        <h5>Customer Booking History</h5>
                        <p class="mb-0 small text-muted">
                            All bookings associated with this customer account
                        </p>
                    </div>

                    <span class="admin-badge status-confirmed">
                        <?= count($bookings) ?> Bookings
                    </span>

                </div>

                <div class="admin-panel-body p-0">

                    <?php if (!empty($bookings)): ?>

                        <div class="admin-table-wrap">

                            <table class="admin-table customer-booking-table">

                                <thead>
                                    <tr>
                                        <th>Booking Reference</th>
                                        <th>Service Provider</th>
                                        <th>Assistance Type</th>
                                        <th>Vehicle</th>
                                        <th>Booking Date</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($bookings as $booking): ?>

                                        <tr>

                                            <td>
                                                <div class="customer-booking-reference">
                                                    <?= e($booking['booking_reference']) ?>
                                                </div>

                                                <div class="customer-booking-subtext">
                                                    Booking #<?= (int)$booking['id'] ?>
                                                </div>
                                            </td>

                                            <td>
                                                <?= e($booking['business_name'] ?: 'Provider unavailable') ?>
                                            </td>

                                            <td>
                                                <?= e($booking['assistance_type']) ?>
                                            </td>

                                            <td>
                                                <?= e($booking['vehicle_type']) ?>
                                            </td>

                                            <td>
                                                <div class="provider-name">
                                                    <?= e(date('d M Y', strtotime($booking['booking_date']))) ?>
                                                </div>

                                                <div class="customer-booking-subtext">
                                                    <?= e(date('h:i A', strtotime($booking['booking_time']))) ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="admin-badge <?= e(customer_view_status_class($booking['booking_status'])) ?>">
                                                    <?= e(customer_view_status_label($booking['booking_status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <a href="<?= BASE_URL ?>/admin/bookings/view.php?id=<?= (int)$booking['id'] ?>"
                                                   style="color:#e63946;font-size:11px;font-weight:750;text-decoration:none;">
                                                    View Booking
                                                </a>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="admin-empty">
                            <h6>No bookings yet</h6>
                            <p>This customer has not made any bookings.</p>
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