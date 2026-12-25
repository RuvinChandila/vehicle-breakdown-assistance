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
        c.full_name LIKE ?
        OR c.mobile_number LIKE ?
        OR c.email LIKE ?
    )";

    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($status !== '') {
    $where[] = "c.status = ?";
    $params[] = $status;
}

$sql = "
    SELECT
        c.id,
        c.full_name,
        c.mobile_number,
        c.email,
        c.status,
        c.created_at,
        COUNT(b.id) AS total_bookings
    FROM customers c
    LEFT JOIN bookings b
        ON b.customer_id = c.id
";

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= "
    GROUP BY
        c.id,
        c.full_name,
        c.mobile_number,
        c.email,
        c.status,
        c.created_at
    ORDER BY c.created_at DESC, c.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalCustomers = count($customers);

function customer_status_class($status)
{
    return $status === 'active' ? 'status-active' : 'status-inactive';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Management | RoadRescue Admin</title>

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

        .customer-table td {
            vertical-align: middle;
        }

        .customer-avatar {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #fff0f1;
            color: #e63946;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 850;
            margin-right: 9px;
            flex-shrink: 0;
        }

        .customer-name-cell {
            display: flex;
            align-items: center;
            min-width: 160px;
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
                    Customer Management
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
                    <h1>Customers</h1>
                    <p>View and manage customer accounts registered with RoadRescue.</p>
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

            <!-- SEARCH AND FILTER -->

            <div class="provider-filter">

                <form method="GET" action="">

                    <div class="row g-3 align-items-end">

                        <div class="col-lg-7 col-md-8">

                            <label class="form-label small fw-bold">
                                Search Customers
                            </label>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search by name, mobile number or email..."
                                value="<?= e($search) ?>"
                            >

                        </div>

                        <div class="col-lg-3 col-md-4">

                            <label class="form-label small fw-bold">
                                Account Status
                            </label>

                            <select name="status" class="form-select">

                                <option value="">All Customers</option>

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

            <!-- CUSTOMER TABLE -->

            <div class="admin-panel">

                <div class="admin-panel-header d-flex justify-content-between align-items-center">

                    <div>
                        <h5 class="mb-1">Registered Customers</h5>
                        <p class="mb-0 small text-muted">
                            Customer accounts and booking activity
                        </p>
                    </div>

                    <span class="admin-badge status-confirmed">
                        <?= number_format($totalCustomers) ?> Found
                    </span>

                </div>

                <div class="admin-panel-body p-0">

                    <?php if (!empty($customers)): ?>

                        <div class="admin-table-wrap">

                            <table class="admin-table customer-table">

                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Contact Number</th>
                                        <th>Email Address</th>
                                        <th>Total Bookings</th>
                                        <th>Registered Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($customers as $customer): ?>

                                        <?php
                                        $initial = strtoupper(
                                            mb_substr(trim($customer['full_name']), 0, 1)
                                        );
                                        ?>

                                        <tr>

                                            <td>
                                                <div class="customer-name-cell">

                                                    <span class="customer-avatar">
                                                        <?= e($initial) ?>
                                                    </span>

                                                    <div>
                                                        <div class="provider-name">
                                                            <?= e($customer['full_name']) ?>
                                                        </div>

                                                        <div class="provider-subtext">
                                                            Customer #<?= (int)$customer['id'] ?>
                                                        </div>
                                                    </div>

                                                </div>
                                            </td>

                                            <td>
                                                <?= e($customer['mobile_number']) ?>
                                            </td>

                                            <td>
                                                <?= e($customer['email']) ?>
                                            </td>

                                            <td>
                                                <span class="admin-badge status-confirmed">
                                                    <?= (int)$customer['total_bookings'] ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div class="provider-name">
                                                    <?= !empty($customer['created_at'])
                                                        ? e(date('d M Y', strtotime($customer['created_at'])))
                                                        : 'Not available' ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="admin-badge <?= e(customer_status_class($customer['status'])) ?>">
                                                    <?= e(ucfirst($customer['status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div class="provider-action-links">

                                                    <a href="<?= BASE_URL ?>/admin/customers/view.php?id=<?= (int)$customer['id'] ?>"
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
                            <h6>No customers found</h6>
                            <p>
                                There are no customers matching your search criteria.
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