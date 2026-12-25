
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $id !== null && $id !== false && $id > 0;

$provider = [
    'business_name' => '',
    'business_registration_number' => '',
    'owner_name' => '',
    'contact_number' => '',
    'email' => '',
    'address' => '',
    'province' => '',
    'district' => '',
    'city' => '',
    'latitude' => '',
    'longitude' => '',
    'description' => '',
    'registration_status' => 'pending',
    'availability_status' => 'inactive',
    'admin_notes' => ''
];

$selectedServices = [];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare("
        SELECT *
        FROM service_providers
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        http_response_code(404);
        exit('Service provider not found.');
    }

    $provider = array_merge($provider, $existing);

    $stmt = $pdo->prepare("
        SELECT service_id
        FROM provider_services
        WHERE provider_id = ?
    ");
    $stmt->execute([$id]);

    $selectedServices = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );
}

// Load active services.
$stmt = $pdo->query("
    SELECT id, service_name
    FROM services
    WHERE status = 'active'
    ORDER BY service_name
");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session has expired. Please refresh the page.';
    }

    $fields = [
        'business_name',
        'business_registration_number',
        'owner_name',
        'contact_number',
        'email',
        'address',
        'province',
        'district',
        'city',
        'latitude',
        'longitude',
        'description',
        'registration_status',
        'availability_status',
        'admin_notes'
    ];

    foreach ($fields as $field) {
        $provider[$field] = trim($_POST[$field] ?? '');
    }

    $selectedServices = array_values(array_unique(array_filter(
        array_map('intval', $_POST['services'] ?? []),
        fn($value) => $value > 0
    )));

    // Required fields.
    foreach ([
        'business_name' => 'Business name',
        'owner_name' => 'Owner name',
        'contact_number' => 'Contact number',
        'address' => 'Business address',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude'
    ] as $field => $label) {
        if ($provider[$field] === '') {
            $errors[] = $label . ' is required.';
        }
    }

    if (strlen($provider['business_name']) > 200) {
        $errors[] = 'Business name cannot exceed 200 characters.';
    }

    if (strlen($provider['owner_name']) > 150) {
        $errors[] = 'Owner name cannot exceed 150 characters.';
    }

    if (strlen($provider['contact_number']) > 20) {
        $errors[] = 'Contact number cannot exceed 20 characters.';
    }

    if ($provider['email'] !== '' &&
        (!filter_var($provider['email'], FILTER_VALIDATE_EMAIL) ||
         strlen($provider['email']) > 150)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($provider['business_registration_number']) > 100) {
        $errors[] = 'Business registration number cannot exceed 100 characters.';
    }

    if (
        !is_numeric($provider['latitude']) ||
        (float)$provider['latitude'] < -90 ||
        (float)$provider['latitude'] > 90
    ) {
        $errors[] = 'Please enter a valid latitude between -90 and 90.';
    }

    if (
        !is_numeric($provider['longitude']) ||
        (float)$provider['longitude'] < -180 ||
        (float)$provider['longitude'] > 180
    ) {
        $errors[] = 'Please enter a valid longitude between -180 and 180.';
    }

    if (!in_array($provider['registration_status'], ['pending', 'approved', 'rejected'], true)) {
        $errors[] = 'Invalid registration status.';
    }

    if (!in_array($provider['availability_status'], ['active', 'inactive'], true)) {
        $errors[] = 'Invalid availability status.';
    }

    // An unapproved or rejected provider must not be publicly active.
    if ($provider['registration_status'] !== 'approved') {
        $provider['availability_status'] = 'inactive';
    }

    // Confirm selected services exist and are active.
    if ($selectedServices) {
        $placeholders = implode(',', array_fill(0, count($selectedServices), '?'));

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM services
            WHERE status = 'active'
              AND id IN ($placeholders)
        ");
        $stmt->execute($selectedServices);

        if ((int)$stmt->fetchColumn() !== count($selectedServices)) {
            $errors[] = 'One or more selected services are unavailable.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $registrationNumber =
                $provider['business_registration_number'] !== ''
                    ? $provider['business_registration_number']
                    : null;

            $email =
                $provider['email'] !== ''
                    ? $provider['email']
                    : null;

            if ($isEdit) {

                $stmt = $pdo->prepare("
                    UPDATE service_providers SET
                        business_name = ?,
                        business_registration_number = ?,
                        owner_name = ?,
                        contact_number = ?,
                        email = ?,
                        address = ?,
                        province = ?,
                        district = ?,
                        city = ?,
                        latitude = ?,
                        longitude = ?,
                        description = ?,
                        registration_status = ?,
                        availability_status = ?,
                        admin_notes = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $provider['business_name'],
                    $registrationNumber,
                    $provider['owner_name'],
                    $provider['contact_number'],
                    $email,
                    $provider['address'],
                    $provider['province'] ?: null,
                    $provider['district'] ?: null,
                    $provider['city'] ?: null,
                    $provider['latitude'],
                    $provider['longitude'],
                    $provider['description'] ?: null,
                    $provider['registration_status'],
                    $provider['availability_status'],
                    $provider['admin_notes'] ?: null,
                    $id
                ]);

                $providerId = $id;

                $stmt = $pdo->prepare("
                    DELETE FROM provider_services
                    WHERE provider_id = ?
                ");
                $stmt->execute([$providerId]);

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO service_providers (
                        business_name,
                        business_registration_number,
                        owner_name,
                        contact_number,
                        email,
                        address,
                        province,
                        district,
                        city,
                        latitude,
                        longitude,
                        description,
                        registration_status,
                        availability_status,
                        admin_notes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $provider['business_name'],
                    $registrationNumber,
                    $provider['owner_name'],
                    $provider['contact_number'],
                    $email,
                    $provider['address'],
                    $provider['province'] ?: null,
                    $provider['district'] ?: null,
                    $provider['city'] ?: null,
                    $provider['latitude'],
                    $provider['longitude'],
                    $provider['description'] ?: null,
                    $provider['registration_status'],
                    $provider['availability_status'],
                    $provider['admin_notes'] ?: null
                ]);

                $providerId = (int)$pdo->lastInsertId();
            }

            if ($selectedServices) {
                $insertService = $pdo->prepare("
                    INSERT INTO provider_services (provider_id, service_id)
                    VALUES (?, ?)
                ");

                foreach ($selectedServices as $serviceId) {
                    $insertService->execute([$providerId, $serviceId]);
                }
            }

            $pdo->commit();

            $message = $isEdit
                ? 'Provider information updated successfully.'
                : 'New service provider added successfully.';

            header(
                'Location: ' . BASE_URL .
                '/admin/providers/index.php?success=' .
                urlencode($message)
            );
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('RoadRescue provider save error: ' . $e->getMessage());

            if ($e->getCode() === '23000') {
                $errors[] = 'This business registration number may already be registered. Please check the details.';
            } else {
                $errors[] = 'Unable to save provider information. Please check the database and try again.';
            }
        }
    }
}

$pageHeading = $isEdit ? 'Edit Service Provider' : 'Add New Service Provider';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageHeading) ?> | RoadRescue Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <link rel="stylesheet"
          href="<?= BASE_URL ?>/admin/assets/css/admin.css">

    <style>
        .provider-form-card {
            background:#fff;
            border:1px solid #e9edf3;
            border-radius:12px;
            padding:25px;
            margin-bottom:20px;
        }

        .provider-form-card h3 {
            font-size:15px;
            font-weight:850;
            color:#172033;
            margin-bottom:20px;
        }

        .provider-form-card label {
            font-size:12px;
            font-weight:750;
            color:#465166;
            margin-bottom:7px;
        }

        .provider-form-card .form-control,
        .provider-form-card .form-select {
            min-height:42px;
            font-size:13px;
        }

        .provider-form-card textarea.form-control {
            min-height:100px;
        }

        .service-option {
            display:flex;
            gap:9px;
            align-items:center;
            padding:11px;
            border:1px solid #e9edf3;
            border-radius:8px;
            font-size:12px;
            margin-bottom:8px;
        }

        .service-option input {
            accent-color:#e63946;
        }

        .form-actions {
            display:flex;
            gap:10px;
            justify-content:flex-end;
            flex-wrap:wrap;
        }

        .save-provider-btn {
            background:#e63946;
            color:#fff;
            border:0;
            border-radius:8px;
            padding:11px 19px;
            font-size:12px;
            font-weight:800;
        }

        .save-provider-btn:hover {
            background:#c92e3a;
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
                <div class="admin-topbar-title">
                    <?= e($pageHeading) ?>
                </div>
            </div>
            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
            </div>
        </header>

        <div class="admin-content">

            <div class="mb-4">
                <a href="<?= BASE_URL ?>/admin/providers/index.php"
                   class="admin-text-link">← Back to providers</a>

                <h1 class="mt-3 mb-1"
                    style="font-size:24px;font-weight:850;color:#172033;">
                    <?= e($pageHeading) ?>
                </h1>

                <p class="text-secondary small">
                    Enter provider business information and select the services offered.
                </p>
            </div>

            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="provider-form-card">
                    <h3>Business Information</h3>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label>Business Name *</label>
                            <input type="text" name="business_name"
                                   class="form-control" required maxlength="200"
                                   value="<?= e($provider['business_name']) ?>">
                        </div>

                        <div class="col-md-6">
                            <label>Business Registration Number</label>
                            <input type="text" name="business_registration_number"
                                   class="form-control" maxlength="100"
                                   value="<?= e($provider['business_registration_number'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label>Owner Name *</label>
                            <input type="text" name="owner_name"
                                   class="form-control" required maxlength="150"
                                   value="<?= e($provider['owner_name']) ?>">
                        </div>

                        <div class="col-md-6">
                            <label>Contact Number *</label>
                            <input type="tel" name="contact_number"
                                   class="form-control" required maxlength="20"
                                   value="<?= e($provider['contact_number']) ?>">
                        </div>

                        <div class="col-md-6">
                            <label>Email Address</label>
                            <input type="email" name="email"
                                   class="form-control" maxlength="150"
                                   value="<?= e($provider['email'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label>City</label>
                            <input type="text" name="city"
                                   class="form-control"
                                   value="<?= e($provider['city'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label>District</label>
                            <input type="text" name="district"
                                   class="form-control"
                                   value="<?= e($provider['district'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label>Province</label>
                            <input type="text" name="province"
                                   class="form-control"
                                   value="<?= e($provider['province'] ?? '') ?>">
                        </div>

                        <div class="col-12">
                            <label>Business Address *</label>
                            <textarea name="address" class="form-control"
                                      required><?= e($provider['address']) ?></textarea>
                        </div>

                        <div class="col-12">
                            <label>Business Description</label>
                            <textarea name="description" class="form-control"><?= e($provider['description'] ?? '') ?></textarea>
                        </div>

                    </div>
                </div>

                <div class="provider-form-card">
                    <h3>Business Location Coordinates</h3>

                    <p class="text-secondary small">
                        Enter the provider's latitude and longitude. These coordinates are used to show the provider in nearby customer searches.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Latitude *</label>
                            <input type="number" name="latitude"
                                   class="form-control" step="any"
                                   min="-90" max="90" required
                                   value="<?= e((string)$provider['latitude']) ?>"
                                   placeholder="Example: 6.9271">
                        </div>

                        <div class="col-md-6">
                            <label>Longitude *</label>
                            <input type="number" name="longitude"
                                   class="form-control" step="any"
                                   min="-180" max="180" required
                                   value="<?= e((string)$provider['longitude']) ?>"
                                   placeholder="Example: 79.8612">
                        </div>
                    </div>
                </div>

                <div class="provider-form-card">
                    <h3>Services Offered</h3>

                    <?php if ($services): ?>
                        <div class="row">

                            <?php foreach ($services as $service): ?>
                                <div class="col-md-6 col-lg-4">
                                    <label class="service-option">
                                        <input type="checkbox"
                                               name="services[]"
                                               value="<?= (int)$service['id'] ?>"
                                               <?= in_array((int)$service['id'], $selectedServices, true) ? 'checked' : '' ?>>
                                        <?= e($service['service_name']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>

                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning small">
                            No active services are available. Add services before assigning them to this provider.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="provider-form-card">
                    <h3>Registration and Availability</h3>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label>Registration Status</label>
                            <select name="registration_status" class="form-select">
                                <option value="pending" <?= $provider['registration_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $provider['registration_status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $provider['registration_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Availability Status</label>
                            <select name="availability_status" class="form-select">
                                <option value="active" <?= $provider['availability_status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $provider['availability_status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                            <small class="text-secondary">
                                Only approved providers can be active.
                            </small>
                        </div>

                        <div class="col-12">
                            <label>Administrator Notes</label>
                            <textarea name="admin_notes" class="form-control"
                                      placeholder="Internal notes about this provider..."><?= e($provider['admin_notes'] ?? '') ?></textarea>
                        </div>

                    </div>
                </div>

                <div class="form-actions mb-4">
                    <a href="<?= BASE_URL ?>/admin/providers/index.php"
                       class="btn btn-outline-secondary btn-sm px-4">
                        Cancel
                    </a>

                    <button type="submit" class="save-provider-btn">
                        <?= $isEdit ? 'Save Provider Changes' : 'Add Provider' ?>
                    </button>
                </div>

            </form>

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
