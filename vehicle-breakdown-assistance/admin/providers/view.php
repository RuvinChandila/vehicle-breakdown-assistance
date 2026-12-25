
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: ' . BASE_URL . '/admin/providers/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT *
    FROM service_providers
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$provider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    http_response_code(404);
    exit('Provider not found.');
}

$stmt = $pdo->prepare("
    SELECT s.service_name
    FROM provider_services ps
    INNER JOIN services s ON s.id = ps.service_id
    WHERE ps.provider_id = ?
    ORDER BY s.service_name
");
$stmt->execute([$id]);
$services = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM bookings
    WHERE provider_id = ?
");
$stmt->execute([$id]);
$bookingCount = (int)$stmt->fetchColumn();

function view_provider_badge(string $status): string {
    return in_array($status, ['pending', 'approved', 'rejected'], true)
        ? 'status-' . $status
        : 'status-pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Provider Details | RoadRescue Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <link rel="stylesheet"
          href="<?= BASE_URL ?>/admin/assets/css/admin.css">

    <style>
        .provider-detail-card {
            background:#fff;
            border:1px solid #e9edf3;
            border-radius:12px;
            padding:24px;
            margin-bottom:18px;
        }

        .provider-detail-card h3 {
            color:#172033;
            font-size:15px;
            font-weight:850;
            margin-bottom:20px;
        }

        .detail-item {
            margin-bottom:18px;
        }

        .detail-item span {
            display:block;
            color:#929bad;
            font-size:11px;
            margin-bottom:6px;
        }

        .detail-item strong {
            display:block;
            color:#273449;
            font-size:13px;
            overflow-wrap:anywhere;
        }

        .service-chip {
            display:inline-block;
            background:#f1f4f9;
            color:#344054;
            border-radius:7px;
            padding:8px 12px;
            margin:0 6px 8px 0;
            font-size:11px;
            font-weight:700;
        }

        .provider-detail-actions {
            display:flex;
            flex-wrap:wrap;
            gap:10px;
        }
    </style>
</head>
<body>

<div class="admin-layout">

    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="admin-main">

        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="admin-mobile-toggle"
                        id="adminMenuToggle">☰</button>
                <div class="admin-topbar-title">Provider Details</div>
            </div>
            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
            </div>
        </header>

        <div class="admin-content">

            <a href="<?= BASE_URL ?>/admin/providers/index.php"
               class="admin-text-link">← Back to providers</a>

            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mt-3 mb-4">
                <div>
                    <h1 style="font-size:24px;font-weight:850;color:#172033;">
                        <?= e($provider['business_name']) ?>
                    </h1>
                    <p class="text-secondary small mb-0">
                        Provider ID: #<?= (int)$provider['id'] ?>
                    </p>
                </div>

                <div class="provider-detail-actions">
                    <a class="btn btn-outline-dark btn-sm"
                       href="<?= BASE_URL ?>/admin/providers/form.php?id=<?= (int)$id ?>">
                        Edit Provider
                    </a>
                </div>
            </div>

            <div class="provider-detail-card">

                <h3>Registration and Availability</h3>

                <div class="d-flex gap-2 flex-wrap">
                    <span class="admin-badge <?= e(view_provider_badge($provider['registration_status'])) ?>">
                        Registration: <?= e(ucfirst($provider['registration_status'])) ?>
                    </span>

                    <span class="admin-badge <?= $provider['availability_status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                        Availability: <?= e(ucfirst($provider['availability_status'])) ?>
                    </span>
                </div>

                <div class="mt-4">
                    <strong style="font-size:13px;color:#172033;">
                        <?= number_format($bookingCount) ?>
                    </strong>
                    <span class="text-secondary small"> associated bookings</span>
                </div>

            </div>

            <div class="provider-detail-card">

                <h3>Administrator Actions</h3>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger small">
                        <?= e($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <p class="text-secondary small">
                    Manage the registration and availability of this service provider.
                </p>

                <?php if ($provider['registration_status'] === 'pending'): ?>

                    <form method="POST"
                        action="<?= BASE_URL ?>/admin/providers/action.php"
                        class="mb-3">

                        <input type="hidden" name="csrf_token"
                            value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="provider_id"
                            value="<?= (int)$id ?>">
                        <input type="hidden" name="action" value="approve">

                        <label class="form-label small fw-bold">Approval Notes (Optional)</label>
                        <textarea name="admin_notes" class="form-control mb-3"
                                rows="2" placeholder="Notes about provider approval..."></textarea>

                        <button class="btn btn-success btn-sm">
                            ✓ Approve Provider
                        </button>
                    </form>

                    <form method="POST"
                        action="<?= BASE_URL ?>/admin/providers/action.php"
                        class="mb-3">

                        <input type="hidden" name="csrf_token"
                            value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="provider_id"
                            value="<?= (int)$id ?>">
                        <input type="hidden" name="action" value="reject">

                        <label class="form-label small fw-bold">Rejection Reason</label>
                        <textarea name="admin_notes" class="form-control mb-3"
                                rows="2" placeholder="Explain why this provider is being rejected..."
                                required></textarea>

                        <button class="btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to reject this provider?')">
                            Reject Provider
                        </button>
                    </form>

                <?php elseif ($provider['registration_status'] === 'approved'): ?>

                    <?php if ($provider['availability_status'] === 'active'): ?>

                        <form method="POST"
                            action="<?= BASE_URL ?>/admin/providers/action.php"
                            class="mb-3">

                            <input type="hidden" name="csrf_token"
                                value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="provider_id"
                                value="<?= (int)$id ?>">
                            <input type="hidden" name="action" value="deactivate">

                            <button class="btn btn-warning btn-sm"
                                    onclick="return confirm('Deactivate this provider?')">
                                Deactivate Provider
                            </button>
                        </form>

                    <?php else: ?>

                        <form method="POST"
                            action="<?= BASE_URL ?>/admin/providers/action.php"
                            class="mb-3">

                            <input type="hidden" name="csrf_token"
                                value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="provider_id"
                                value="<?= (int)$id ?>">
                            <input type="hidden" name="action" value="activate">

                            <button class="btn btn-success btn-sm">
                                Activate Provider
                            </button>
                        </form>

                    <?php endif; ?>

                <?php elseif ($provider['registration_status'] === 'rejected'): ?>

                    <p class="text-secondary small">
                        This provider has been rejected. You can change the registration
                        status to approved from the Edit Provider page if the application
                        is reconsidered.
                    </p>

                <?php endif; ?>

                <hr>

                <form method="POST"
                    action="<?= BASE_URL ?>/admin/providers/action.php"
                    onsubmit="return confirm('Permanently delete this provider? This cannot be undone.')">

                    <input type="hidden" name="csrf_token"
                        value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="provider_id"
                        value="<?= (int)$id ?>">
                    <input type="hidden" name="action" value="delete">

                    <button class="btn btn-outline-danger btn-sm">
                        Delete Provider
                    </button>

                    <p class="text-secondary mt-2 mb-0" style="font-size:11px;">
                        Providers with existing bookings cannot be permanently deleted.
                    </p>
                </form>

            </div>


            <div class="provider-detail-card">
                <h3>Business Information</h3>

                <div class="row">

                    <div class="col-md-6 detail-item">
                        <span>Business Name</span>
                        <strong><?= e($provider['business_name']) ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Business Registration Number</span>
                        <strong><?= e($provider['business_registration_number'] ?: 'Not provided') ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Owner Name</span>
                        <strong><?= e($provider['owner_name']) ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Contact Number</span>
                        <strong><?= e($provider['contact_number']) ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Email</span>
                        <strong><?= e($provider['email'] ?: 'Not provided') ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>City</span>
                        <strong><?= e($provider['city'] ?: 'Not provided') ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>District</span>
                        <strong><?= e($provider['district'] ?: 'Not provided') ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Province</span>
                        <strong><?= e($provider['province'] ?: 'Not provided') ?></strong>
                    </div>

                    <div class="col-12 detail-item">
                        <span>Business Address</span>
                        <strong><?= nl2br(e($provider['address'])) ?></strong>
                    </div>

                    <div class="col-12 detail-item">
                        <span>Description</span>
                        <strong><?= nl2br(e($provider['description'] ?: 'No description provided.')) ?></strong>
                    </div>

                </div>
            </div>

            <div class="provider-detail-card">
                <h3>Location Coordinates</h3>

                <div class="row">
                    <div class="col-md-6 detail-item">
                        <span>Latitude</span>
                        <strong><?= e((string)$provider['latitude']) ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Longitude</span>
                        <strong><?= e((string)$provider['longitude']) ?></strong>
                    </div>
                </div>

                <a href="https://www.openstreetmap.org/?mlat=<?= urlencode((string)$provider['latitude']) ?>&mlon=<?= urlencode((string)$provider['longitude']) ?>#map=16/<?= urlencode((string)$provider['latitude']) ?>/<?= urlencode((string)$provider['longitude']) ?>"
                   target="_blank" rel="noopener"
                   class="admin-text-link">
                    View location on OpenStreetMap ↗
                </a>
            </div>

            <div class="provider-detail-card">
                <h3>Assigned Services</h3>

                <?php if ($services): ?>
                    <?php foreach ($services as $service): ?>
                        <span class="service-chip"><?= e($service) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-secondary small mb-0">
                        No services assigned to this provider.
                    </p>
                <?php endif; ?>
            </div>

            <div class="provider-detail-card">
                <h3>Administrator Notes</h3>
                <p class="text-secondary small mb-0">
                    <?= $provider['admin_notes']
                        ? nl2br(e($provider['admin_notes']))
                        : 'No administrator notes.' ?>
                </p>
            </div>

            <div class="provider-detail-card">
                <h3>Record Information</h3>

                <div class="row">
                    <div class="col-md-6 detail-item">
                        <span>Created At</span>
                        <strong><?= e($provider['created_at'] ?: '—') ?></strong>
                    </div>

                    <div class="col-md-6 detail-item">
                        <span>Last Updated</span>
                        <strong><?= e($provider['updated_at'] ?: '—') ?></strong>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
const menuToggle = document.getElementById('adminMenuToggle');
const sidebar = document.getElementById('adminSidebar');
const overlay = document.getElementById('adminOverlay');

menuToggle.addEventListener('click', () => {
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
});

overlay.addEventListener('click', () => {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
});
</script>

</body>
</html>
