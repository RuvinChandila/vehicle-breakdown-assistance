
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

if (empty($_SESSION['admin_service_csrf'])) {
    $_SESSION['admin_service_csrf'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $id !== null && $id !== false && $id > 0;

$service = [
    'service_name' => '',
    'description' => '',
    'status' => 'active'
];

$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $existingService = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingService) {
        header('Location: index.php?error=' . urlencode('Service not found.'));
        exit;
    }

    $service = $existingService;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['admin_service_csrf'] ?? '';

    if (
        !is_string($token) ||
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $token)
    ) {
        $errors[] = 'Security validation failed. Please refresh the page and try again.';
    }

    $service['service_name'] = trim($_POST['service_name'] ?? '');
    $service['description'] = trim($_POST['description'] ?? '');
    $service['status'] = trim($_POST['status'] ?? 'active');

    if ($service['service_name'] === '') {
        $errors[] = 'Service name is required.';
    } elseif (mb_strlen($service['service_name']) > 150) {
        $errors[] = 'Service name cannot exceed 150 characters.';
    }

    if (!in_array($service['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Invalid service status.';
    }

    if (!$errors) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("
                    UPDATE services
                    SET service_name = ?,
                        description = ?,
                        status = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $service['service_name'],
                    $service['description'] !== '' ? $service['description'] : null,
                    $service['status'],
                    $id
                ]);

                header('Location: index.php?message=' . urlencode('Service updated successfully.'));
                exit;

            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO services (
                        service_name,
                        description,
                        status
                    ) VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $service['service_name'],
                    $service['description'] !== '' ? $service['description'] : null,
                    $service['status']
                ]);

                header('Location: index.php?message=' . urlencode('New service added successfully.'));
                exit;
            }

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'A service with this name already exists.';
            } else {
                error_log('Service save error: ' . $e->getMessage());
                $errors[] = 'Unable to save the service. Please try again.';
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Service' : 'Add New Service';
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
        .service-form-heading {
            margin-bottom: 25px;
            text-align: center;
        }

        .service-form-heading h1 {
            color: #172033;
            font-size: 24px;
            font-weight: 850;
            margin-bottom: 6px;
        }

        .service-form-heading p {
            color: #8792a5;
            font-size: 13px;
            margin: 0;
        }

        .service-form-card {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            overflow: hidden;
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
        }

        .service-form-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid #edf0f5;
        }

        .service-form-card-header h5 {
            color: #172033;
            font-size: 14px;
            font-weight: 850;
            margin: 0;
        }

        .service-form-card-body {
            padding: 24px;
        }

        .service-form-card .form-label {
            color: #344054;
            font-size: 12px;
            font-weight: 750;
        }

        .service-form-card .form-control,
        .service-form-card .form-select {
            min-height: 43px;
            font-size: 13px;
        }

        .service-form-card textarea.form-control {
            min-height: 140px;
        }

        .service-form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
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
                <div class="admin-topbar-title"><?= e($pageTitle) ?></div>
            </div>

            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
                <strong><?= e($_SESSION['admin_username'] ?? 'Administrator') ?></strong>
            </div>
        </header>

        <div class="admin-content">

            <div class="service-form-heading">
                <h1><?= e($pageTitle) ?></h1>
                <p><?= $isEdit ? 'Update the selected assistance service.' : 'Create a new roadside assistance service.' ?></p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <strong>Please correct the following:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="service-form-card">

                <div class="service-form-card-header">
                    <h5>Service Information</h5>
                </div>

                <div class="service-form-card-body">

                    <form method="POST" action="">

                        <input type="hidden" name="csrf_token"
                               value="<?= e($_SESSION['admin_service_csrf']) ?>">

                        <div class="mb-4">
                            <label for="service_name" class="form-label">
                                Service Name <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                id="service_name"
                                name="service_name"
                                class="form-control"
                                maxlength="150"
                                required
                                placeholder="Example: Vehicle Towing"
                                value="<?= e($service['service_name']) ?>"
                            >
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label">
                                Service Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                class="form-control"
                                rows="5"
                                placeholder="Describe the roadside assistance service..."
                            ><?= e($service['description'] ?? '') ?></textarea>

                            <small class="text-muted">
                                Explain what assistance this service provides to customers.
                            </small>
                        </div>

                        <div class="mb-4">
                            <label for="status" class="form-label">Service Status</label>

                            <select id="status" name="status" class="form-select">
                                <option value="active" <?= $service['status'] === 'active' ? 'selected' : '' ?>>
                                    Active
                                </option>

                                <option value="inactive" <?= $service['status'] === 'inactive' ? 'selected' : '' ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <div class="service-form-actions">
                            <button type="submit" class="btn btn-danger px-4">
                                <?= $isEdit ? 'Save Changes' : 'Add Service' ?>
                            </button>

                            <a href="index.php" class="btn btn-light border px-4">
                                Cancel
                            </a>
                        </div>

                    </form>

                </div>
            </div>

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
