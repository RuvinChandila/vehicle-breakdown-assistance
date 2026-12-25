
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$defaultSettings = [
    'website_name' => 'RoadRescue',
    'website_tagline' => 'Vehicle Breakdown Assistance',
    'contact_email' => '',
    'contact_phone' => '',
    'business_address' => '',
    'business_city' => '',
    'business_country' => 'Sri Lanka',
    'currency' => 'LKR',
    'booking_advance_days' => '30',
    'allow_guest_bookings' => 'yes',
    'maintenance_mode' => 'no'
];

if (empty($_SESSION['admin_settings_csrf'])) {
    $_SESSION['admin_settings_csrf'] = bin2hex(random_bytes(32));
}

try {
    $stmt = $pdo->query("
        SELECT setting_key, setting_value
        FROM system_settings
    ");

    $savedSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $settings = array_merge($defaultSettings, $savedSettings);

} catch (PDOException $e) {
    error_log('Settings load error: ' . $e->getMessage());

    $settings = $defaultSettings;
    $loadError = 'Unable to load saved settings. Check that the system_settings table exists.';
}

$pageTitle = 'System Settings';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | RoadRescue Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin.css">

    <style>
        .settings-page-heading {
            margin-bottom: 25px;
        }

        .settings-page-heading h1 {
            color: #172033;
            font-size: 24px;
            font-weight: 850;
            margin-bottom: 6px;
        }

        .settings-page-heading p {
            color: #8792a5;
            font-size: 13px;
            margin: 0;
        }

        .settings-card {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .settings-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid #edf0f5;
        }

        .settings-card-header h5 {
            color: #172033;
            font-size: 14px;
            font-weight: 850;
            margin-bottom: 4px;
        }

        .settings-card-header p {
            color: #929bad;
            font-size: 11px;
            margin: 0;
        }

        .settings-card-body {
            padding: 22px;
        }

        .settings-card .form-label {
            color: #344054;
            font-size: 12px;
            font-weight: 750;
        }

        .settings-card .form-control,
        .settings-card .form-select {
            min-height: 43px;
            font-size: 13px;
        }

        .settings-card textarea.form-control {
            min-height: 90px;
        }

        .settings-help {
            color: #929bad;
            font-size: 11px;
            margin-top: 5px;
        }

        .settings-save-bar {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 17px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .settings-save-bar p {
            color: #8792a5;
            font-size: 11px;
            margin: 0;
        }

        .settings-save-btn {
            background: #e63946;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 11px 20px;
            font-size: 12px;
            font-weight: 800;
        }

        .settings-save-btn:hover {
            background: #c92e3a;
        }

        .settings-warning {
            border-left: 4px solid #e6a23c;
            background: #fff9eb;
            padding: 13px 15px;
            border-radius: 6px;
            color: #805b19;
            font-size: 12px;
            line-height: 1.6;
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="admin-main">

        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="admin-mobile-toggle" id="adminMenuToggle">☰</button>
                <div class="admin-topbar-title">System Settings</div>
            </div>

            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
                <strong><?= e($_SESSION['admin_username'] ?? 'Administrator') ?></strong>
            </div>
        </header>

        <div class="admin-content">

            <div class="settings-page-heading">
                <h1>System Settings</h1>
                <p>Configure the general information and operational preferences of RoadRescue.</p>
            </div>

            <?php if (!empty($loadError)): ?>
                <div class="alert alert-danger"><?= e($loadError) ?></div>
            <?php endif; ?>

            <?php if (!empty($_GET['message'])): ?>
                <div class="alert alert-success"><?= e($_GET['message']) ?></div>
            <?php endif; ?>

            <?php if (!empty($_GET['error'])): ?>
                <div class="alert alert-danger"><?= e($_GET['error']) ?></div>
            <?php endif; ?>
      
            <?php if (!empty($_SESSION['admin_settings_errors'])): ?>
                <div class="alert alert-danger">
                    <strong>Please correct the following:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($_SESSION['admin_settings_errors'] as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php unset($_SESSION['admin_settings_errors']); ?>
            <?php endif; ?>

            <form method="POST" action="save.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['admin_settings_csrf']) ?>"
                >

                <!-- GENERAL SETTINGS -->
                <div class="settings-card">

                    <div class="settings-card-header">
                        <h5>General Settings</h5>
                        <p>Basic website information.</p>
                    </div>

                    <div class="settings-card-body">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label" for="website_name">Website Name</label>

                                <input
                                    type="text"
                                    id="website_name"
                                    name="website_name"
                                    class="form-control"
                                    maxlength="150"
                                    required
                                    value="<?= e($settings['website_name']) ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="website_tagline">Website Tagline</label>

                                <input
                                    type="text"
                                    id="website_tagline"
                                    name="website_tagline"
                                    class="form-control"
                                    maxlength="255"
                                    value="<?= e($settings['website_tagline']) ?>"
                                >
                            </div>

                        </div>
                    </div>

                </div>

                <!-- CONTACT SETTINGS -->
                <div class="settings-card">

                    <div class="settings-card-header">
                        <h5>Contact Information</h5>
                        <p>Official contact details for the RoadRescue platform.</p>
                    </div>

                    <div class="settings-card-body">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label" for="contact_email">Contact Email</label>

                                <input
                                    type="email"
                                    id="contact_email"
                                    name="contact_email"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= e($settings['contact_email']) ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contact_phone">Contact Telephone</label>

                                <input
                                    type="text"
                                    id="contact_phone"
                                    name="contact_phone"
                                    class="form-control"
                                    maxlength="30"
                                    value="<?= e($settings['contact_phone']) ?>"
                                >
                            </div>

                        </div>
                    </div>

                </div>

                <!-- BUSINESS INFORMATION -->
                <div class="settings-card">

                    <div class="settings-card-header">
                        <h5>Business Information</h5>
                        <p>Location and address information for the platform.</p>
                    </div>

                    <div class="settings-card-body">
                        <div class="row g-3">

                            <div class="col-12">
                                <label class="form-label" for="business_address">Business Address</label>

                                <textarea
                                    id="business_address"
                                    name="business_address"
                                    class="form-control"
                                    maxlength="1000"
                                ><?= e($settings['business_address']) ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="business_city">City</label>

                                <input
                                    type="text"
                                    id="business_city"
                                    name="business_city"
                                    class="form-control"
                                    maxlength="100"
                                    value="<?= e($settings['business_city']) ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="business_country">Country</label>

                                <input
                                    type="text"
                                    id="business_country"
                                    name="business_country"
                                    class="form-control"
                                    maxlength="100"
                                    value="<?= e($settings['business_country']) ?>"
                                >
                            </div>

                        </div>
                    </div>

                </div>

                <!-- BOOKING SETTINGS -->
                <div class="settings-card">

                    <div class="settings-card-header">
                        <h5>Booking Settings</h5>
                        <p>Configure booking-related preferences.</p>
                    </div>

                    <div class="settings-card-body">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label" for="booking_advance_days">
                                    Maximum Advance Booking Period
                                </label>

                                <input
                                    type="number"
                                    id="booking_advance_days"
                                    name="booking_advance_days"
                                    class="form-control"
                                    min="1"
                                    max="365"
                                    required
                                    value="<?= e($settings['booking_advance_days']) ?>"
                                >

                                <div class="settings-help">
                                    Maximum number of days customers can book in advance.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="allow_guest_bookings">
                                    Allow Guest Bookings
                                </label>

                                <select
                                    id="allow_guest_bookings"
                                    name="allow_guest_bookings"
                                    class="form-select"
                                >
                                    <option value="yes" <?= $settings['allow_guest_bookings'] === 'yes' ? 'selected' : '' ?>>
                                        Yes
                                    </option>

                                    <option value="no" <?= $settings['allow_guest_bookings'] === 'no' ? 'selected' : '' ?>>
                                        No
                                    </option>
                                </select>

                                <div class="settings-help">
                                    Whether customers may submit bookings without logging in.
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

                <!-- SYSTEM SETTINGS -->
                <div class="settings-card">

                    <div class="settings-card-header">
                        <h5>System Preferences</h5>
                        <p>Currency and system availability preferences.</p>
                    </div>

                    <div class="settings-card-body">

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label" for="currency">Default Currency</label>

                                <select id="currency" name="currency" class="form-select">
                                    <option value="LKR" <?= $settings['currency'] === 'LKR' ? 'selected' : '' ?>>
                                        LKR - Sri Lankan Rupee
                                    </option>

                                    <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>>
                                        USD - US Dollar
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="maintenance_mode">Maintenance Mode</label>

                                <select id="maintenance_mode" name="maintenance_mode" class="form-select">
                                    <option value="no" <?= $settings['maintenance_mode'] === 'no' ? 'selected' : '' ?>>
                                        Disabled
                                    </option>

                                    <option value="yes" <?= $settings['maintenance_mode'] === 'yes' ? 'selected' : '' ?>>
                                        Enabled
                                    </option>
                                </select>

                                <div class="settings-help">
                                    This preference is stored here. Public-site maintenance enforcement must be connected separately.
                                </div>
                            </div>

                        </div>

                        <div class="settings-warning mt-4">
                            <strong>Important:</strong> Enabling maintenance mode in this form only saves the preference. It does not automatically block customer access until the public website is connected to this setting.
                        </div>

                    </div>

                </div>

                <div class="settings-save-bar">
                    <p>Changes are saved to the RoadRescue database.</p>

                    <button type="submit" class="settings-save-btn">
                        Save All Settings
                    </button>
                </div>

            </form>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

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
