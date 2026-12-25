<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');

$allowedStatuses = ['active', 'inactive'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(
        s.service_name LIKE ?
        OR s.description LIKE ?
    )";

    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
}

if ($status !== '') {
    $where[] = "s.status = ?";
    $params[] = $status;
}

$sql = "
    SELECT
        s.id,
        s.service_name,
        s.description,
        s.status,
        s.created_at,
        COUNT(DISTINCT ps.provider_id) AS provider_count
    FROM services s
    LEFT JOIN provider_services ps
        ON ps.service_id = s.id
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= "
    GROUP BY
        s.id,
        s.service_name,
        s.description,
        s.status,
        s.created_at
    ORDER BY
        CASE s.status
            WHEN 'active' THEN 1
            WHEN 'inactive' THEN 2
            ELSE 3
        END,
        s.service_name ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalServices = count($services);

function service_status_class($status)
{
    return $status === 'active' ? 'status-active' : 'status-inactive';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Service Management | RoadRescue Admin</title>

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

        .service-table td {
            vertical-align: middle;
        }

        .service-description {
            color: #7d8799;
            font-size: 11px;
            line-height: 1.5;
            max-width: 320px;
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
                    Service Management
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
                    <h1>Services</h1>
                    <p>Manage the breakdown assistance services offered through RoadRescue.</p>
                </div>

                <a href="<?= BASE_URL ?>/admin/services/form.php"
                   class="provider-add-btn">
                    + Add New Service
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

            <!-- SEARCH AND FILTER -->

            <div class="provider-filter">

                <form method="GET" action="">

                    <div class="row g-3 align-items-end">

                        <div class="col-lg-7 col-md-8">

                            <label class="form-label small fw-bold">
                                Search Services
                            </label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search by service name or description..."
                                value="<?= e($search) ?>"
                            >

                        </div>

                        <div class="col-lg-3 col-md-4">

                            <label class="form-label small fw-bold">
                                Service Status
                            </label>

                            <select name="status" class="form-select">

                                <option value="">All Services</option>

                                <option value="active"
                                    <?= $status === 'active' ? 'selected' : '' ?>>
                                    Active
                                </option>

                                <option value="inactive"
                                    <?= $status === 'inactive' ? 'selected' : '' ?>>
                                    Inactive
                                </option>

                            </select>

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

            <!-- SERVICES TABLE -->

            <div class="admin-panel">

                <div class="admin-panel-header d-flex justify-content-between align-items-center">

                    <div>
                        <h5 class="mb-1">Registered Services</h5>
                        <p class="mb-0 small text-muted">
                            Assistance categories available to service providers
                        </p>
                    </div>

                    <span class="admin-badge status-confirmed">
                        <?= number_format($totalServices) ?> Found
                    </span>

                </div>

                <div class="admin-panel-body p-0">

                    <?php if (!empty($services)): ?>

                        <div class="admin-table-wrap">

                            <table class="admin-table service-table">

                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Description</th>
                                        <th>Service Providers</th>
                                        <th>Created Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($services as $service): ?>

                                        <tr>

                                            <td>
                                                <div class="provider-name">
                                                    <?= e($service['service_name']) ?>
                                                </div>

                                                <div class="provider-subtext">
                                                    Service #<?= (int)$service['id'] ?>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="service-description">
                                                    <?= e($service['description'] ?: 'No description provided.') ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="admin-badge status-confirmed">
                                                    <?= (int)$service['provider_count'] ?>
                                                    Providers
                                                </span>
                                            </td>

                                            <td>
                                                <?= !empty($service['created_at'])
                                                    ? e(date('d M Y', strtotime($service['created_at'])))
                                                    : 'Not available' ?>
                                            </td>

                                            <td>
                                                <span class="admin-badge <?= e(service_status_class($service['status'])) ?>">
                                                    <?= e(ucfirst($service['status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div class="provider-action-links">
                                                    <a href="<?= BASE_URL ?>/admin/services/form.php?id=<?= (int)$service['id'] ?>"
                                                    style="color:#e63946;">
                                                        Edit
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
                            <h6>No services found</h6>
                            <p>
                                Add your first assistance service to get started.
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