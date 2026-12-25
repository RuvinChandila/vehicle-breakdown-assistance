
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$availability = trim($_GET['availability'] ?? '');

$allowedStatuses = ['pending', 'approved', 'rejected'];
$allowedAvailability = ['active', 'inactive'];

$sql = "
    SELECT
        sp.id,
        sp.business_name,
        sp.owner_name,
        sp.contact_number,
        sp.email,
        sp.city,
        sp.district,
        sp.registration_status,
        sp.availability_status,
        sp.created_at,
        COUNT(DISTINCT ps.service_id) AS service_count
    FROM service_providers sp
    LEFT JOIN provider_services ps ON ps.provider_id = sp.id
    LEFT JOIN services s ON s.id = ps.service_id
        AND s.status = 'active'
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            sp.business_name LIKE ?
            OR sp.owner_name LIKE ?
            OR sp.contact_number LIKE ?
            OR sp.email LIKE ?
            OR sp.city LIKE ?
            OR sp.district LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    array_push(
        $params,
        $term, $term, $term, $term, $term, $term
    );
}

if (in_array($status, $allowedStatuses, true)) {
    $sql .= " AND sp.registration_status = ?";
    $params[] = $status;
}

if (in_array($availability, $allowedAvailability, true)) {
    $sql .= " AND sp.availability_status = ?";
    $params[] = $availability;
}

$sql .= "
    GROUP BY sp.id
    ORDER BY
        CASE sp.registration_status
            WHEN 'pending' THEN 1
            WHEN 'approved' THEN 2
            WHEN 'rejected' THEN 3
            ELSE 4
        END,
        sp.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$providers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProviders = count($providers);

function provider_badge(string $status): string {
    $allowed = ['pending', 'approved', 'rejected'];
    return in_array($status, $allowed, true)
        ? 'status-' . $status
        : 'status-pending';
}

function availability_badge(string $status): string {
    return $status === 'active' ? 'status-active' : 'status-inactive';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Service Providers | RoadRescue Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <link rel="stylesheet"
          href="<?= BASE_URL ?>/admin/assets/css/admin.css">

    <style>
        .provider-page-heading {
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:15px;
            margin-bottom:25px;
            flex-wrap:wrap;
        }

        .provider-page-heading h1 {
            color: #172033;
            font-size:24px;
            font-weight:850;
            margin:0 0 6px;
        }

        .provider-page-heading p {
            color: #8792a5;
            font-size:13px;
            margin:0;
        }

        .provider-add-btn {
            background: #e63946;
            color:white;
            text-decoration:none;
            border-radius:8px;
            padding:11px 16px;
            font-size:12px;
            font-weight:800;
        }

        .provider-add-btn:hover {
            color:white;
            background:#c92e3a;
        }

        .provider-filter {
            background:white;
            border:1px solid #e9edf3;
            border-radius:12px;
            padding:18px;
            margin-bottom:20px;
        }

        .provider-filter .form-control,
        .provider-filter .form-select {
            min-height:42px;
            font-size:12px;
        }

        .provider-action-links {
            display:flex;
            gap:9px;
            flex-wrap:wrap;
        }

        .provider-action-links a {
            font-size:11px;
            font-weight:750;
            text-decoration:none;
        }

        .provider-name {
            color: #172033;
            font-weight:800;
        }

        .provider-subtext {
            color: #929bad;
            font-size:10px;
            margin-top:4px;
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
                <div class="admin-topbar-title">Service Provider Management</div>
            </div>

            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
                <strong><?= e($_SESSION['admin_username']) ?></strong>
            </div>
        </header>

        <div class="admin-content">

            <div class="provider-page-heading">
                <div>
                    <h1>Service Providers</h1>
                    <p>Manage registrations, provider information and availability.</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/providers/form.php"
                   class="provider-add-btn">
                    + Add New Provider
                </a>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success small">
                    <?= e($_GET['success']) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger small">
                    <?= e($_GET['error']) ?>
                </div>
            <?php endif; ?>

            <div class="provider-filter">
                <form method="GET" class="row g-3 align-items-end">

                    <div class="col-lg-5">
                        <label class="form-label small fw-bold">Search Providers</label>
                        <input type="text" name="search"
                               class="form-control"
                               placeholder="Business, owner, phone, email or city"
                               value="<?= e($search) ?>">
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label small fw-bold">Registration Status</label>
                        <select name="status" class="form-select">
                            <option value="">All statuses</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>

                    <div class="col-lg-2">
                        <label class="form-label small fw-bold">Availability</label>
                        <select name="availability" class="form-select">
                            <option value="">All</option>
                            <option value="active" <?= $availability === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $availability === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-12 d-flex gap-2">
                        <button class="btn btn-danger w-100" style="font-size:12px;font-weight:800;">
                            Search
                        </button>
                        <a href="<?= BASE_URL ?>/admin/providers/index.php"
                           class="btn btn-light border w-100" style="font-size:12px;font-weight:800;">
                            Reset
                        </a>
                    </div>

                </form>
            </div>

            <div class="admin-panel">

                <div class="admin-panel-header">
                    <h3>Registered Providers</h3>
                    <span class="admin-badge status-confirmed">
                        <?= number_format($totalProviders) ?> Found
                    </span>
                </div>

                <div class="admin-table-wrap">

                    <?php if ($providers): ?>

                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Provider</th>
                                    <th>Contact</th>
                                    <th>Location</th>
                                    <th>Services</th>
                                    <th>Registration</th>
                                    <th>Availability</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php foreach ($providers as $provider): ?>

                                <tr>
                                    <td>
                                        <div class="provider-name">
                                            <?= e($provider['business_name']) ?>
                                        </div>
                                        <div class="provider-subtext">
                                            Owner: <?= e($provider['owner_name']) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= e($provider['contact_number']) ?>
                                        <div class="provider-subtext">
                                            <?= e($provider['email'] ?: 'No email') ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= e($provider['city'] ?: '—') ?>
                                        <div class="provider-subtext">
                                            <?= e($provider['district'] ?: '') ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= (int)$provider['service_count'] ?>
                                    </td>

                                    <td>
                                        <span class="admin-badge <?= e(provider_badge($provider['registration_status'])) ?>">
                                            <?= e(ucfirst($provider['registration_status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="admin-badge <?= e(availability_badge($provider['availability_status'])) ?>">
                                            <?= e(ucfirst($provider['availability_status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="provider-action-links">
                                            <a href="<?= BASE_URL ?>/admin/providers/view.php?id=<?= (int)$provider['id'] ?>">
                                                View
                                            </a>

                                            <a href="<?= BASE_URL ?>/admin/providers/form.php?id=<?= (int)$provider['id'] ?>">
                                                Edit
                                            </a>
                                        </div>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                            </tbody>
                        </table>

                    <?php else: ?>

                        <div class="admin-empty">
                            No service providers found matching your search.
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
