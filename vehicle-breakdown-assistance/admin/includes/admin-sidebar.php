
<?php
$currentAdminPath = str_replace('\\', '/', $_SERVER['PHP_SELF']);

$isDashboardSection = preg_match('#/admin/index\.php$#', $currentAdminPath);
$isProviderSection = strpos($currentAdminPath, '/admin/providers/') !== false;
$isBookingSection = strpos($currentAdminPath, '/admin/bookings/') !== false;
$isCustomerSection = strpos($currentAdminPath, '/admin/customers/') !== false;
$isServiceSection = strpos($currentAdminPath, '/admin/services/') !== false;
$isReviewSection = strpos($currentAdminPath, '/admin/reviews/') !== false;
$isReportSection = strpos($currentAdminPath, '/admin/reports/') !== false;
$isSettingsSection = strpos($currentAdminPath, '/admin/settings/') !== false;

$adminName = $_SESSION['admin_username'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));
?>

<div class="admin-overlay" id="adminOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">

    <!-- Brand -->
    <div class="admin-brand">

        <a href="<?= BASE_URL ?>/admin/index.php"
           class="admin-brand-row"
           style="display:flex;align-items:center;justify-content:center;padding:20px 15px;text-decoration:none;">

            <img
                src="<?= BASE_URL ?>/assets/images/RoadRescue.png"
                alt="RoadRescue"
                style="width:100%;max-width:190px;height:65px;object-fit:contain;"
            >

        </a>

        <p style="text-align:center;margin:0 0 15px;font-size:10px;letter-spacing:1.5px;">
            ADMINISTRATION PANEL
        </p>

    </div>

    <!-- Navigation -->
    <nav class="admin-nav">

        <div class="admin-nav-label">Main Menu</div>

        <!-- Dashboard -->
        <a href="<?= BASE_URL ?>/admin/index.php"
           class="admin-nav-link <?= $isDashboardSection ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <!-- Service Providers -->
        <a href="<?= BASE_URL ?>/admin/providers/index.php"
           class="admin-nav-link <?= $isProviderSection ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i>
            <span>Service Providers</span>
        </a>

        <!-- Bookings -->
        <a href="<?= BASE_URL ?>/admin/bookings/index.php"
           class="admin-nav-link <?= $isBookingSection ? 'active' : '' ?>">
            <i class="bi bi-calendar-check-fill"></i>
            <span>Booking</span>
        </a>

        <!-- Customers -->
        <a href="<?= BASE_URL ?>/admin/customers/index.php"
           class="admin-nav-link <?= $isCustomerSection ? 'active' : '' ?>">
            <i class="bi bi-person-fill"></i>
            <span>Customers</span>
        </a>

        <!-- Services -->
        <a href="<?= BASE_URL ?>/admin/services/index.php"
           class="admin-nav-link <?= $isServiceSection ? 'active' : '' ?>">
            <i class="bi bi-tools"></i>
            <span>Services</span>
        </a>

        <!-- Reviews -->
        <a href="<?= BASE_URL ?>/admin/reviews/index.php"
           class="admin-nav-link <?= $isReviewSection ? 'active' : '' ?>">
            <i class="bi bi-star-fill"></i>
            <span>Reviews</span>
        </a>

        <!-- Reports -->
        <a href="<?= BASE_URL ?>/admin/reports/index.php"
           class="admin-nav-link <?= $isReportSection ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-fill"></i>
            <span>Reports</span>
        </a>

        <!-- Settings -->
        <a href="<?= BASE_URL ?>/admin/settings/index.php"
           class="admin-nav-link <?= $isSettingsSection ? 'active' : '' ?>">
            <i class="bi bi-gear-fill"></i>
            <span>Settings</span>
        </a>

        <div class="admin-nav-label">Website</div>

        <!-- View Website -->
        <a href="<?= BASE_URL ?>/index.php"
           target="_blank"
           rel="noopener noreferrer"
           class="admin-nav-link">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>View Website</span>
        </a>

    </nav>

    <!-- Admin Profile and Logout -->
    <div class="admin-sidebar-bottom">

        <div class="admin-profile">

            <div class="admin-avatar">
                <?= e($adminInitial) ?>
            </div>

            <div>
                <strong><?= e($adminName) ?></strong>
                <span>System Administrator</span>
            </div>

        </div>

        <form method="POST" action="<?= BASE_URL ?>/admin/logout.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <button type="submit" class="admin-logout">
                <i class="bi bi-box-arrow-left"></i>
                <span>Sign Out</span>
            </button>

        </form>

    </div>

</aside>

<!-- Bootstrap Icons -->
<link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
