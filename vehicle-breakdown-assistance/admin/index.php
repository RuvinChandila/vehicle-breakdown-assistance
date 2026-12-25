
<?php
require_once __DIR__ . '/includes/admin-auth.php';

require_admin_login();

$adminName = $_SESSION['admin_username'] ?? 'Administrator';

/**
 * Safely retrieve a single dashboard count.
 */
function admin_count(PDO $pdo, string $sql): int
{
    try {
        return (int) $pdo->query($sql)->fetchColumn();
    } catch (PDOException $e) {
        error_log('RoadRescue dashboard count error: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Safely format a booking status.
 */
function booking_status_class(string $status): string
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

/**
 * Safely format a provider registration status.
 */
function provider_status_class(string $status): string
{
    return in_array($status, ['pending', 'approved', 'rejected'], true)
        ? 'status-' . $status
        : 'status-pending';
}

/* =====================================================
   CUSTOMER STATISTICS
===================================================== */

$totalCustomers = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM customers"
);

$activeCustomers = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM customers WHERE status = 'active'"
);

/* =====================================================
   SERVICE PROVIDER STATISTICS
===================================================== */

$totalProviders = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM service_providers"
);

$pendingProviders = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM service_providers
     WHERE registration_status = 'pending'"
);

$approvedProviders = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM service_providers
     WHERE registration_status = 'approved'"
);

$rejectedProviders = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM service_providers
     WHERE registration_status = 'rejected'"
);

$activeProviders = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM service_providers
     WHERE registration_status = 'approved'
     AND availability_status = 'active'"
);

/* =====================================================
   BOOKING STATISTICS
===================================================== */

$totalBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings"
);

$pendingBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending'"
);

$confirmedBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'confirmed'"
);

$rejectedBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'rejected'"
);

$inProgressBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'in_progress'"
);

$completedBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'completed'"
);

$cancelledBookings = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM bookings WHERE booking_status = 'cancelled'"
);

/* =====================================================
   SERVICE STATISTICS
===================================================== */

$totalServices = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM services"
);

$activeServices = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM services WHERE status = 'active'"
);

/* =====================================================
   REVIEW STATISTICS
===================================================== */

$totalReviews = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM reviews"
);

$publishedReviews = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM reviews WHERE review_status = 'published'"
);

$flaggedReviews = admin_count(
    $pdo,
    "SELECT COUNT(*) FROM reviews WHERE review_status = 'flagged'"
);

$averageRating = 0;

try {
    $stmt = $pdo->query("
        SELECT AVG(rating)
        FROM reviews
        WHERE review_status = 'published'
    ");

    $averageRating = (float) ($stmt->fetchColumn() ?: 0);

} catch (PDOException $e) {
    error_log('RoadRescue dashboard rating error: ' . $e->getMessage());
}

/* =====================================================
   RECENT BOOKINGS
===================================================== */

$recentBookings = [];

try {
    $stmt = $pdo->query("
        SELECT
            b.id,
            b.booking_reference,
            b.customer_name,
            b.customer_mobile,
            b.booking_status,
            b.booking_date,
            b.booking_time,
            b.created_at,
            sp.business_name
        FROM bookings b
        LEFT JOIN service_providers sp
            ON sp.id = b.provider_id
        ORDER BY b.created_at DESC, b.id DESC
        LIMIT 7
    ");

    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('RoadRescue recent bookings error: ' . $e->getMessage());
}

/* =====================================================
   PENDING PROVIDER APPROVALS
===================================================== */

$pendingProviderList = [];

try {
    $stmt = $pdo->query("
        SELECT
            id,
            business_name,
            owner_name,
            contact_number,
            city,
            district,
            created_at
        FROM service_providers
        WHERE registration_status = 'pending'
        ORDER BY created_at ASC
        LIMIT 6
    ");

    $pendingProviderList = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('RoadRescue pending providers error: ' . $e->getMessage());
}

/* =====================================================
   RECENT PROVIDER REGISTRATIONS
===================================================== */

$recentProviders = [];

try {
    $stmt = $pdo->query("
        SELECT
            id,
            business_name,
            city,
            district,
            registration_status,
            availability_status,
            created_at
        FROM service_providers
        ORDER BY created_at DESC
        LIMIT 5
    ");

    $recentProviders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('RoadRescue recent providers error: ' . $e->getMessage());
}

/* =====================================================
   BOOKING ACTIVITY - LAST 7 DAYS
===================================================== */

$bookingActivity = [];
$bookingActivityTotal = 0;

for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));

    $bookingActivity[$day] = [
        'label' => date('D', strtotime($day)),
        'count' => 0
    ];
}

try {
    $stmt = $pdo->query("
        SELECT
            DATE(created_at) AS booking_day,
            COUNT(*) AS total
        FROM bookings
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        GROUP BY DATE(created_at)
        ORDER BY booking_day ASC
    ");

    $activityRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($activityRows as $row) {
        $day = $row['booking_day'];

        if (isset($bookingActivity[$day])) {
            $bookingActivity[$day]['count'] = (int) $row['total'];
            $bookingActivityTotal += (int) $row['total'];
        }
    }

} catch (PDOException $e) {
    error_log('RoadRescue booking activity error: ' . $e->getMessage());
}

$maximumDailyBookings = 1;

foreach ($bookingActivity as $activity) {
    $maximumDailyBookings = max(
        $maximumDailyBookings,
        $activity['count']
    );
}

/* =====================================================
   PAGE INFORMATION
===================================================== */

$pageTitle = 'Admin Dashboard';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?> | RoadRescue</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
    >

    <!-- Admin CSS -->
    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/admin/assets/css/admin.css"
    >

    <!-- Dashboard Styles -->
    <style>

        .dashboard-chart {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 14px;
            min-height: 230px;
            padding: 25px 10px 5px;
            border-bottom: 1px solid var(--admin-border);
        }

        .dashboard-chart-column {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 190px;
            gap: 9px;
        }

        .dashboard-chart-value {
            font-size: 12px;
            font-weight: 700;
            color: var(--admin-text);
        }

        .dashboard-chart-bar-area {
            width: 100%;
            height: 145px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .dashboard-chart-bar {
            width: min(42px, 75%);
            min-height: 4px;
            background: var(--admin-red);
            border-radius: 7px 7px 2px 2px;
            transition: opacity .2s ease;
        }

        .dashboard-chart-bar:hover {
            opacity: .75;
        }

        .dashboard-chart-label {
            font-size: 12px;
            color: var(--admin-muted);
        }

        .dashboard-chart-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 18px;
            font-size: 13px;
            color: var(--admin-muted);
        }

        .dashboard-chart-total {
            font-size: 22px;
            font-weight: 700;
            color: var(--admin-text);
        }

        .dashboard-action-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
        }

        .dashboard-action-card {
            display: flex;
            flex-direction: column;
            gap: 7px;
            padding: 18px;
            border: 1px solid var(--admin-border);
            border-radius: 12px;
            text-decoration: none;
            color: var(--admin-text);
            background: #fff;
            transition: .2s ease;
        }

        .dashboard-action-card:hover {
            border-color: var(--admin-red);
            transform: translateY(-2px);
            color: var(--admin-red);
        }

        .dashboard-action-icon {
            font-size: 25px;
            margin-bottom: 5px;
        }

        .dashboard-action-card strong {
            font-size: 14px;
        }

        .dashboard-action-card small {
            color: var(--admin-muted);
            font-size: 12px;
        }

        .dashboard-approval-count {
            font-size: 12px;
            padding: 5px 9px;
            border-radius: 20px;
            background: #fff3e0;
            color: #a85a00;
            font-weight: 700;
        }

        .dashboard-review-rating {
            color: #d99400;
            font-weight: 700;
        }

        .dashboard-stat-link {
            display: block;
            color: inherit;
            text-decoration: none;
        }

        .dashboard-stat-link:hover {
            color: inherit;
        }

        .dashboard-table-action {
            color: var(--admin-red);
            text-decoration: none;
            font-weight: 600;
            white-space: nowrap;
        }

        .dashboard-table-action:hover {
            text-decoration: underline;
        }

        /* Dashboard Bootstrap Icons */

        .admin-stat-icon,
        .admin-summary-icon {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .admin-stat-icon i,
        .admin-summary-icon i {
            font-size: 21px;
        }

        .dashboard-action-icon i {
            font-size: 25px;
        }

        .dashboard-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
        }

        @media (max-width: 900px) {
            .dashboard-action-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 576px) {
            .dashboard-action-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .dashboard-chart {
                gap: 5px;
                padding-left: 0;
                padding-right: 0;
            }

            .dashboard-chart-column {
                gap: 6px;
            }
        }

    </style>

</head>

<body>

<div class="admin-layout">

    <?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>

    <main class="admin-main">

        <!-- TOP BAR -->

        <header class="admin-topbar">

            <div class="d-flex align-items-center gap-3">

                <button
                    type="button"
                    class="admin-mobile-toggle"
                    id="adminMenuToggle"
                    aria-label="Open navigation"
                >
                    <i class="bi bi-list"></i>
                </button>

                <div class="admin-topbar-title">
                    Administrator Dashboard
                </div>

            </div>

            <div class="admin-topbar-right">

                <span>
                    <span class="admin-status-dot"></span>
                    System Online
                </span>

                <strong><?= e($adminName) ?></strong>

            </div>

        </header>

        <div class="admin-content">

            <!-- WELCOME SECTION -->

            <section class="admin-welcome">

                <div>

                    <h1>
                        Welcome back, <?= e($adminName) ?>!
                    </h1>

                    <p>
                        Here's what's happening with your RoadRescue platform.
                    </p>

                </div>

                <div class="admin-date">
                    <?= date('l, d F Y') ?>
                </div>

            </section>


            <!-- PLATFORM OVERVIEW -->

            <h2 class="admin-section-title">
                Platform Overview
            </h2>

            <section class="admin-stats-grid">

                <a
                    href="<?= BASE_URL ?>/admin/customers/index.php"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Total Customers
                            </span>

                            <div class="admin-stat-icon icon-blue">
                                <i class="bi bi-people-fill"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($totalCustomers) ?>
                        </div>

                        <div class="admin-stat-note">
                            <?= number_format($activeCustomers) ?> active customers
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/providers/index.php"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Total Providers
                            </span>

                            <div class="admin-stat-icon icon-purple">
                                <i class="bi bi-building-fill-check"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($totalProviders) ?>
                        </div>

                        <div class="admin-stat-note">
                            <?= number_format($approvedProviders) ?> approved providers
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/bookings/index.php"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Total Bookings
                            </span>

                            <div class="admin-stat-icon icon-red">
                                <i class="bi bi-calendar-check-fill"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($totalBookings) ?>
                        </div>

                        <div class="admin-stat-note">
                            All booking requests
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/bookings/index.php?status=pending"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Pending Bookings
                            </span>

                            <div class="admin-stat-icon icon-orange">
                                <i class="bi bi-clock-history"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($pendingBookings) ?>
                        </div>

                        <div class="admin-stat-note">
                            Awaiting a decision
                        </div>

                    </div>
                </a>

            </section>


            <!-- MANAGEMENT STATISTICS -->

            <h2 class="admin-section-title">
                Management Statistics
            </h2>

            <section class="admin-stats-grid">

                <a
                    href="<?= BASE_URL ?>/admin/providers/index.php?status=pending"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Pending Providers
                            </span>

                            <div class="admin-stat-icon icon-orange">
                                <i class="bi bi-hourglass-split"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($pendingProviders) ?>
                        </div>

                        <div class="admin-stat-note">
                            Awaiting admin approval
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/providers/index.php?availability=active"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Active Providers
                            </span>

                            <div class="admin-stat-icon icon-green">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($activeProviders) ?>
                        </div>

                        <div class="admin-stat-note">
                            Approved and available
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/bookings/index.php?status=in_progress"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                In Progress
                            </span>

                            <div class="admin-stat-icon icon-purple">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($inProgressBookings) ?>
                        </div>

                        <div class="admin-stat-note">
                            Assistance underway
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/bookings/index.php?status=completed"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Completed Bookings
                            </span>

                            <div class="admin-stat-icon icon-green">
                                <i class="bi bi-check2-circle"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($completedBookings) ?>
                        </div>

                        <div class="admin-stat-note">
                            Successfully completed
                        </div>

                    </div>
                </a>

            </section>


            <!-- REVIEWS AND SERVICES -->

            <h2 class="admin-section-title">
                Services and Customer Feedback
            </h2>

            <section class="admin-stats-grid">

                <a
                    href="<?= BASE_URL ?>/admin/services/index.php"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Active Services
                            </span>

                            <div class="admin-stat-icon icon-blue">
                                <i class="bi bi-tools"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($activeServices) ?>
                        </div>

                        <div class="admin-stat-note">
                            Out of <?= number_format($totalServices) ?> total services
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/reviews/index.php"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Total Reviews
                            </span>

                            <div class="admin-stat-icon icon-purple">
                                <i class="bi bi-chat-square-text-fill"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($totalReviews) ?>
                        </div>

                        <div class="admin-stat-note">
                            <?= number_format($publishedReviews) ?> published reviews
                        </div>

                    </div>
                </a>


                <a
                    href="<?= BASE_URL ?>/admin/reviews/index.php?status=flagged"
                    class="dashboard-stat-link"
                >
                    <div class="admin-stat-card">

                        <div class="admin-stat-top">

                            <span class="admin-stat-label">
                                Flagged Reviews
                            </span>

                            <div class="admin-stat-icon icon-orange">
                                <i class="bi bi-flag-fill"></i>
                            </div>

                        </div>

                        <div class="admin-stat-value">
                            <?= number_format($flaggedReviews) ?>
                        </div>

                        <div class="admin-stat-note">
                            Require moderation
                        </div>

                    </div>
                </a>


                <div class="admin-stat-card">

                    <div class="admin-stat-top">

                        <span class="admin-stat-label">
                            Average Rating
                        </span>

                        <div class="admin-stat-icon icon-green">
                            <i class="bi bi-star-fill"></i>
                        </div>

                    </div>

                    <div class="admin-stat-value dashboard-review-rating">
                        <?= number_format($averageRating, 1) ?>
                        <small style="font-size: 14px;">/ 5</small>
                    </div>

                    <div class="admin-stat-note">
                        Published customer reviews
                    </div>

                </div>

            </section>


            <!-- BOOKING ACTIVITY -->

            <h2 class="admin-section-title">
            </h2>

            <section class="admin-dashboard-grid">

                <!-- SEVEN DAY CHART -->

                <div class="admin-panel">

                    <div class="admin-panel-header">

                        <h3>
                            Booking Activity - Last 7 Days
                        </h3>

                        <span class="admin-badge status-approved">
                            <?= number_format($bookingActivityTotal) ?> Bookings
                        </span>

                    </div>

                    <div class="admin-panel-body">

                        <div class="dashboard-chart">

                            <?php foreach ($bookingActivity as $activity): ?>

                                <?php
                                $barHeight = $activity['count'] > 0
                                    ? max(
                                        5,
                                        ($activity['count'] / $maximumDailyBookings) * 100
                                    )
                                    : 3;
                                ?>

                                <div class="dashboard-chart-column">

                                    <div class="dashboard-chart-value">
                                        <?= number_format($activity['count']) ?>
                                    </div>

                                    <div class="dashboard-chart-bar-area">

                                        <div
                                            class="dashboard-chart-bar"
                                            style="height: <?= e((string)$barHeight) ?>%;"
                                            title="<?= e($activity['label']) ?>: <?= number_format($activity['count']) ?> bookings"
                                        ></div>

                                    </div>

                                    <div class="dashboard-chart-label">
                                        <?= e($activity['label']) ?>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="dashboard-chart-info">

                            <span>
                                Daily booking requests based on registration date.
                            </span>

                            <strong class="dashboard-chart-total">
                                <?= number_format($bookingActivityTotal) ?>
                            </strong>

                        </div>

                    </div>

                </div>


                <!-- BOOKING SUMMARY -->

                <div class="admin-panel">

                    <div class="admin-panel-header">
                        <h3>
                            Booking Summary
                        </h3>
                    </div>

                    <div class="admin-panel-body">

                        <div class="admin-summary-list">

                            <div class="admin-summary-row">

                                <div class="admin-summary-info">

                                    <div class="admin-summary-icon icon-orange">
                                        <i class="bi bi-clock-fill"></i>
                                    </div>

                                    <div>
                                        <strong>Pending</strong>
                                        <span>Awaiting confirmation</span>
                                    </div>

                                </div>

                                <div class="admin-summary-number">
                                    <?= number_format($pendingBookings) ?>
                                </div>

                            </div>


                            <div class="admin-summary-row">

                                <div class="admin-summary-info">

                                    <div class="admin-summary-icon icon-blue">
                                        <i class="bi bi-calendar-check-fill"></i>
                                    </div>

                                    <div>
                                        <strong>Confirmed</strong>
                                        <span>Accepted requests</span>
                                    </div>

                                </div>

                                <div class="admin-summary-number">
                                    <?= number_format($confirmedBookings) ?>
                                </div>

                            </div>


                            <div class="admin-summary-row">

                                <div class="admin-summary-info">

                                    <div class="admin-summary-icon icon-purple">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </div>

                                    <div>
                                        <strong>In Progress</strong>
                                        <span>Currently being handled</span>
                                    </div>

                                </div>

                                <div class="admin-summary-number">
                                    <?= number_format($inProgressBookings) ?>
                                </div>

                            </div>


                            <div class="admin-summary-row">

                                <div class="admin-summary-info">

                                    <div class="admin-summary-icon icon-green">
                                        <i class="bi bi-check-circle-fill"></i>
                                    </div>

                                    <div>
                                        <strong>Completed</strong>
                                        <span>Finished assistance</span>
                                    </div>

                                </div>

                                <div class="admin-summary-number">
                                    <?= number_format($completedBookings) ?>
                                </div>

                            </div>


                            <div class="admin-summary-row">

                                <div class="admin-summary-info">

                                    <div class="admin-summary-icon icon-red">
                                        <i class="bi bi-x-circle-fill"></i>
                                    </div>

                                    <div>
                                        <strong>Cancelled</strong>
                                        <span>Cancelled requests</span>
                                    </div>

                                </div>

                                <div class="admin-summary-number">
                                    <?= number_format($cancelledBookings) ?>
                                </div>

                            </div>


                            <div class="admin-summary-row">

                                <div class="admin-summary-info">

                                    <div class="admin-summary-icon icon-red">
                                        <i class="bi bi-exclamation-circle-fill"></i>
                                    </div>

                                    <div>
                                        <strong>Rejected</strong>
                                        <span>Rejected requests</span>
                                    </div>

                                </div>

                                <div class="admin-summary-number">
                                    <?= number_format($rejectedBookings) ?>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </section>


            <!-- RECENT BOOKINGS -->

            <h2 class="admin-section-title">
            </h2>

            <section class="admin-panel">

                <div class="admin-panel-header">

                    <h3>
                        Latest Bookings
                    </h3>

                    <a
                        href="<?= BASE_URL ?>/admin/bookings/index.php"
                        class="dashboard-table-action"
                    >
                        View All Bookings
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

                <div class="admin-table-wrap">

                    <?php if (!empty($recentBookings)): ?>

                        <table class="admin-table">

                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Customer</th>
                                    <th>Service Provider</th>
                                    <th>Booking Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($recentBookings as $booking): ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?= e($booking['booking_reference']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= e($booking['customer_name']) ?>
                                            </strong>

                                            <br>

                                            <small class="text-secondary">
                                                <?= e($booking['customer_mobile']) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= e($booking['business_name'] ?: 'Provider unavailable') ?>
                                        </td>

                                        <td>
                                            <?= !empty($booking['booking_date'])
                                                ? e(date('d M Y', strtotime($booking['booking_date'])))
                                                : '—' ?>
                                        </td>

                                        <td>

                                            <span class="admin-badge <?= e(booking_status_class($booking['booking_status'])) ?>">
                                                <?= e(ucwords(str_replace('_', ' ', $booking['booking_status']))) ?>
                                            </span>

                                        </td>

                                        <td>

                                            <a
                                                href="<?= BASE_URL ?>/admin/bookings/view.php?id=<?= (int)$booking['id'] ?>"
                                                class="dashboard-table-action"
                                            >
                                                <i class="bi bi-eye-fill"></i>
                                                View
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php else: ?>

                        <div class="admin-empty">
                            <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
                            No booking requests have been submitted yet.
                        </div>

                    <?php endif; ?>

                </div>

            </section>


            <!-- PENDING PROVIDER APPROVALS -->

            <h2 class="admin-section-title">
            </h2>

            <section class="admin-panel">

                <div class="admin-panel-header">

                    <h3>
                        Providers Awaiting Approval
                    </h3>

                    <span class="dashboard-approval-count">
                        <?= number_format($pendingProviders) ?> Pending
                    </span>

                </div>

                <div class="admin-table-wrap">

                    <?php if (!empty($pendingProviderList)): ?>

                        <table class="admin-table">

                            <thead>

                                <tr>
                                    <th>Business Name</th>
                                    <th>Owner</th>
                                    <th>Contact Number</th>
                                    <th>Location</th>
                                    <th>Registered Date</th>
                                    <th>Action</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($pendingProviderList as $provider): ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?= e($provider['business_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= e($provider['owner_name']) ?>
                                        </td>

                                        <td>
                                            <?= e($provider['contact_number']) ?>
                                        </td>

                                        <td>
                                            <?= e(
                                                $provider['city']
                                                ?: $provider['district']
                                                ?: 'Not specified'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= !empty($provider['created_at'])
                                                ? e(date('d M Y', strtotime($provider['created_at'])))
                                                : '—' ?>
                                        </td>

                                        <td>

                                            <a
                                                href="<?= BASE_URL ?>/admin/providers/view.php?id=<?= (int)$provider['id'] ?>"
                                                class="dashboard-table-action"
                                            >
                                                <i class="bi bi-eye-fill"></i>
                                                Review
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php else: ?>

                        <div class="admin-empty">
                            <i class="bi bi-check-circle-fill fs-3 d-block mb-2"></i>

                            <strong>No pending provider approvals.</strong>

                            <p class="mb-0 mt-1">
                                All provider registration requests have been reviewed.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </section>


            <!-- RECENT PROVIDER REGISTRATIONS -->

            <h2 class="admin-section-title">
            </h2>

            <section class="admin-panel">

                <div class="admin-panel-header">

                    <h3>
                        Recently Registered Service Providers
                    </h3>

                    <a
                        href="<?= BASE_URL ?>/admin/providers/index.php"
                        class="dashboard-table-action"
                    >
                        Manage Providers
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

                <div class="admin-table-wrap">

                    <?php if (!empty($recentProviders)): ?>

                        <table class="admin-table">

                            <thead>

                                <tr>
                                    <th>Business Name</th>
                                    <th>Location</th>
                                    <th>Registration Status</th>
                                    <th>Availability</th>
                                    <th>Registered Date</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($recentProviders as $provider): ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?= e($provider['business_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= e(
                                                $provider['city']
                                                ?: $provider['district']
                                                ?: 'Not specified'
                                            ) ?>
                                        </td>

                                        <td>

                                            <span class="admin-badge <?= e(provider_status_class($provider['registration_status'])) ?>">
                                                <?= e(ucfirst($provider['registration_status'])) ?>
                                            </span>

                                        </td>

                                        <td>

                                            <span class="admin-badge <?= $provider['availability_status'] === 'active'
                                                ? 'status-active'
                                                : 'status-inactive' ?>">
                                                <?= e(ucfirst($provider['availability_status'])) ?>
                                            </span>

                                        </td>

                                        <td>
                                            <?= !empty($provider['created_at'])
                                                ? e(date('d M Y', strtotime($provider['created_at'])))
                                                : '—' ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php else: ?>

                        <div class="admin-empty">
                            <i class="bi bi-buildings fs-3 d-block mb-2"></i>
                            No service providers have registered yet.
                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </div>

    </main>

</div>


<!-- MOBILE SIDEBAR SCRIPT -->

<script>

const menuToggle = document.getElementById('adminMenuToggle');
const sidebar = document.getElementById('adminSidebar');
const overlay = document.getElementById('adminOverlay');

function closeAdminMenu() {

    if (sidebar) {
        sidebar.classList.remove('show');
    }

    if (overlay) {
        overlay.classList.remove('show');
    }

}

if (menuToggle && sidebar && overlay) {

    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    });

    overlay.addEventListener('click', closeAdminMenu);

}

</script>

</body>
</html>
