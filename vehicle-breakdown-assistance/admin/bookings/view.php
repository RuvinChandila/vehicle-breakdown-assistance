<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$bookingId || $bookingId < 1) {
    header('Location: index.php?error=' . urlencode('Invalid booking ID.'));
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        b.*,
        sp.business_name,
        sp.owner_name,
        sp.contact_number AS provider_contact,
        sp.email AS provider_email,
        sp.address AS provider_address
    FROM bookings b
    LEFT JOIN service_providers sp
        ON sp.id = b.provider_id
    WHERE b.id = ?
    LIMIT 1
");

$stmt->execute([$bookingId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

$historyStmt = $pdo->prepare("
    SELECT
        id,
        old_status,
        new_status,
        changed_by,
        change_notes,
        changed_at
    FROM booking_status_history
    WHERE booking_id = ?
    ORDER BY changed_at DESC, id DESC
");

$historyStmt->execute([$bookingId]);
$statusHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

$allowedStatuses = [
    'pending',
    'confirmed',
    'rejected',
    'in_progress',
    'completed',
    'cancelled'
];

function booking_view_status_class($status)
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

function booking_view_status_label($status)
{
    return ucwords(str_replace('_', ' ', $status));
}

$hasCoordinates =
    $booking['breakdown_latitude'] !== null &&
    $booking['breakdown_longitude'] !== null &&
    $booking['breakdown_latitude'] !== '' &&
    $booking['breakdown_longitude'] !== '';

$latitude = $hasCoordinates
    ? (float)$booking['breakdown_latitude']
    : null;

$longitude = $hasCoordinates
    ? (float)$booking['breakdown_longitude']
    : null;

$mapUrl = $hasCoordinates
    ? 'https://www.openstreetmap.org/?mlat=' .
        urlencode((string)$latitude) .
        '&mlon=' .
        urlencode((string)$longitude) .
        '#map=16/' .
        urlencode((string)$latitude) .
        '/' .
        urlencode((string)$longitude)
    : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Details | RoadRescue Admin</title>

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

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .detail-item {
            padding-bottom: 13px;
            border-bottom: 1px solid #edf0f4;
            min-width: 0;
        }

        .detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            display: block;
            color: #929bad;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 6px;
        }

        .detail-value {
            color: #172033;
            font-size: 13px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .detail-value a {
            color: #e63946;
            text-decoration: none;
        }

        .detail-text {
            color: #465166;
            font-size: 13px;
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .booking-section {
            margin-bottom: 20px;
        }

        .booking-section .admin-panel-header h5 {
            color: #172033;
            font-size: 14px;
            font-weight: 850;
            margin: 0;
        }

        .booking-section .admin-panel-body {
            padding: 20px;
        }

        .booking-form-label {
            color: #465166;
            font-size: 11px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .booking-form-control {
            min-height: 42px;
            font-size: 12px;
        }

        .booking-history-table td,
        .booking-history-table th {
            vertical-align: middle;
            font-size: 11px;
        }

        .booking-map-link {
            display: inline-block;
            margin-top: 10px;
            color: #e63946;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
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
                    Booking Details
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
                    <h1>Booking Details</h1>
                    <p>
                        Booking reference:
                        <strong><?= e($booking['booking_reference']) ?></strong>
                    </p>
                </div>

                <a href="<?= BASE_URL ?>/admin/bookings/index.php"
                   class="provider-add-btn">
                    ← Back to Bookings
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

            <!-- BOOKING OVERVIEW -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header d-flex justify-content-between align-items-center">

                    <h5>Booking Overview</h5>

                    <span class="admin-badge <?= e(booking_view_status_class($booking['booking_status'])) ?>">
                        <?= e(booking_view_status_label($booking['booking_status'])) ?>
                    </span>

                </div>

                <div class="admin-panel-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <span class="detail-label">Booking Reference</span>
                            <div class="detail-value">
                                <?= e($booking['booking_reference']) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Booking ID</span>
                            <div class="detail-value">
                                #<?= (int)$booking['id'] ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Booking Date</span>
                            <div class="detail-value">
                                <?= e(date('d F Y', strtotime($booking['booking_date']))) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Booking Time</span>
                            <div class="detail-value">
                                <?= e(date('h:i A', strtotime($booking['booking_time']))) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Assistance Type</span>
                            <div class="detail-value">
                                <?= e($booking['assistance_type']) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Booking Created</span>
                            <div class="detail-value">
                                <?= !empty($booking['created_at'])
                                    ? e(date('d M Y, h:i A', strtotime($booking['created_at'])))
                                    : 'Not available' ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Last Updated</span>
                            <div class="detail-value">
                                <?= !empty($booking['updated_at'])
                                    ? e(date('d M Y, h:i A', strtotime($booking['updated_at'])))
                                    : 'Not available' ?>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- CUSTOMER DETAILS -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header">
                    <h5>Customer Details</h5>
                </div>

                <div class="admin-panel-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <span class="detail-label">Customer Name</span>
                            <div class="detail-value">
                                <?= e($booking['customer_name']) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Customer ID</span>
                            <div class="detail-value">
                                <?= $booking['customer_id'] !== null
                                    ? '#' . (int)$booking['customer_id']
                                    : 'Guest booking' ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Mobile Number</span>
                            <div class="detail-value">
                                <a href="tel:<?= e($booking['customer_mobile']) ?>">
                                    <?= e($booking['customer_mobile']) ?>
                                </a>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Email Address</span>
                            <div class="detail-value">
                                <?php if (!empty($booking['customer_email'])): ?>
                                    <a href="mailto:<?= e($booking['customer_email']) ?>">
                                        <?= e($booking['customer_email']) ?>
                                    </a>
                                <?php else: ?>
                                    Not provided
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- SERVICE PROVIDER DETAILS -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header">
                    <h5>Assigned Service Provider</h5>
                </div>

                <div class="admin-panel-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <span class="detail-label">Business Name</span>
                            <div class="detail-value">
                                <?= e($booking['business_name'] ?: 'Provider unavailable') ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Provider ID</span>
                            <div class="detail-value">
                                #<?= (int)$booking['provider_id'] ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Owner Name</span>
                            <div class="detail-value">
                                <?= e($booking['owner_name'] ?: 'Not available') ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Provider Contact</span>
                            <div class="detail-value">
                                <?php if (!empty($booking['provider_contact'])): ?>
                                    <a href="tel:<?= e($booking['provider_contact']) ?>">
                                        <?= e($booking['provider_contact']) ?>
                                    </a>
                                <?php else: ?>
                                    Not available
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Provider Email</span>
                            <div class="detail-value">
                                <?= e($booking['provider_email'] ?: 'Not available') ?>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- VEHICLE DETAILS -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header">
                    <h5>Vehicle Details</h5>
                </div>

                <div class="admin-panel-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <span class="detail-label">Vehicle Type</span>
                            <div class="detail-value">
                                <?= e($booking['vehicle_type']) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Registration Number</span>
                            <div class="detail-value">
                                <?= e($booking['vehicle_registration_number'] ?: 'Not provided') ?>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- BREAKDOWN DETAILS -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header">
                    <h5>Breakdown Details</h5>
                </div>

                <div class="admin-panel-body">

                    <div class="detail-item mb-3">
                        <span class="detail-label">Breakdown Location / Address</span>

                        <div class="detail-value">
                            <?= nl2br(e($booking['breakdown_address'])) ?>
                        </div>

                        <?php if ($hasCoordinates): ?>
                            <a href="<?= e($mapUrl) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="booking-map-link">
                                View Location on OpenStreetMap ↗
                            </a>

                            <div class="provider-subtext mt-2">
                                Latitude: <?= e((string)$latitude) ?> |
                                Longitude: <?= e((string)$longitude) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">Breakdown Description</span>

                        <div class="detail-text">
                            <?= nl2br(e($booking['breakdown_description'])) ?>
                        </div>
                    </div>

                </div>

            </div>

            <!-- ADDITIONAL NOTES -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header">
                    <h5>Additional Notes</h5>
                </div>

                <div class="admin-panel-body">

                    <div class="detail-item mb-3">
                        <span class="detail-label">Customer Notes</span>

                        <div class="detail-text">
                            <?= !empty($booking['additional_notes'])
                                ? nl2br(e($booking['additional_notes']))
                                : 'No additional notes provided.' ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">Administrator Notes</span>

                        <div class="detail-text">
                            <?= !empty($booking['admin_notes'])
                                ? nl2br(e($booking['admin_notes']))
                                : 'No administrator notes added.' ?>
                        </div>
                    </div>

                </div>

            </div>

            <!-- UPDATE BOOKING STATUS -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header">
                    <h5>Manage Booking</h5>
                </div>

                <div class="admin-panel-body">

                    <form method="POST"
                          action="<?= BASE_URL ?>/admin/bookings/action.php">

                        <input type="hidden" name="csrf_token"
                               value="<?= e(csrf_token()) ?>">

                        <input type="hidden" name="booking_id"
                               value="<?= (int)$booking['id'] ?>">

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label class="booking-form-label">
                                    Update Booking Status
                                </label>

                                <select name="booking_status"
                                        class="form-select booking-form-control"
                                        required>

                                    <?php foreach ($allowedStatuses as $bookingStatus): ?>
                                        <option
                                            value="<?= e($bookingStatus) ?>"
                                            <?= $booking['booking_status'] === $bookingStatus ? 'selected' : '' ?>
                                        >
                                            <?= e(booking_view_status_label($bookingStatus)) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-md-6">

                                <label class="booking-form-label">
                                    Status Change Notes
                                </label>

                                <input type="text"
                                       name="change_notes"
                                       class="form-control booking-form-control"
                                       maxlength="1000"
                                       placeholder="Reason for changing the status">

                            </div>

                            <div class="col-12">

                                <label class="booking-form-label">
                                    Administrator Notes
                                </label>

                                <textarea name="admin_notes"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Add or update internal administrator notes"><?= e($booking['admin_notes'] ?? '') ?></textarea>

                                <small class="text-muted">
                                    These notes are for administrators and are separate from the customer's notes.
                                </small>

                            </div>

                            <div class="col-12">

                                <button type="submit"
                                        class="provider-add-btn">
                                    Save Booking Changes
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

            <!-- STATUS HISTORY -->

            <div class="admin-panel booking-section">

                <div class="admin-panel-header d-flex justify-content-between align-items-center">

                    <h5>Booking Status History</h5>

                    <span class="admin-badge status-confirmed">
                        <?= count($statusHistory) ?> Records
                    </span>

                </div>

                <div class="admin-panel-body p-0">

                    <?php if (!empty($statusHistory)): ?>

                        <div class="admin-table-wrap">

                            <table class="admin-table booking-history-table">

                                <thead>
                                    <tr>
                                        <th>Previous Status</th>
                                        <th>New Status</th>
                                        <th>Changed By</th>
                                        <th>Notes</th>
                                        <th>Date & Time</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($statusHistory as $history): ?>

                                        <tr>

                                            <td>
                                                <?php if (!empty($history['old_status'])): ?>
                                                    <span class="admin-badge <?= e(booking_view_status_class($history['old_status'])) ?>">
                                                        <?= e(booking_view_status_label($history['old_status'])) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">Initial status</span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <span class="admin-badge <?= e(booking_view_status_class($history['new_status'])) ?>">
                                                    <?= e(booking_view_status_label($history['new_status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= $history['changed_by'] !== null
                                                    ? 'Admin #' . (int)$history['changed_by']
                                                    : 'System' ?>
                                            </td>

                                            <td>
                                                <?= e($history['change_notes'] ?: '—') ?>
                                            </td>

                                            <td>
                                                <?= e(date('d M Y, h:i A', strtotime($history['changed_at']))) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="admin-empty">
                            <h6>No status history available</h6>
                            <p>Status changes will appear here.</p>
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