
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=' . urlencode('Invalid review ID.'));
    exit;
}

if (empty($_SESSION['admin_review_csrf'])) {
    $_SESSION['admin_review_csrf'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare("
    SELECT
        r.*,
        b.booking_reference,
        b.booking_status,
        b.booking_date,
        b.booking_time,
        b.vehicle_type,
        b.vehicle_registration_number,
        sp.business_name,
        sp.contact_number,
        sp.email AS provider_email
    FROM reviews r
    LEFT JOIN bookings b ON b.id = r.booking_id
    LEFT JOIN service_providers sp ON sp.id = r.provider_id
    WHERE r.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    header('Location: index.php?error=' . urlencode('Review not found.'));
    exit;
}

$pageTitle = 'Review Details';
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
        .review-detail-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .review-detail-heading h1 {
            color: #172033;
            font-size: 24px;
            font-weight: 850;
            margin-bottom: 6px;
        }

        .review-detail-heading p {
            color: #8792a5;
            font-size: 13px;
            margin: 0;
        }

        .review-detail-card {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .review-detail-card-header {
            padding: 17px 20px;
            border-bottom: 1px solid #edf0f5;
        }

        .review-detail-card-header h5 {
            margin: 0;
            color: #172033;
            font-size: 14px;
            font-weight: 850;
        }

        .review-detail-card-body {
            padding: 20px;
        }

        .review-detail-label {
            color: #929bad;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .review-detail-value {
            color: #172033;
            font-size: 13px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .review-detail-item {
            margin-bottom: 19px;
        }

        .review-full-text {
            background: #f8f9fb;
            border: 1px solid #edf0f5;
            border-radius: 10px;
            padding: 18px;
            color: #4b5565;
            font-size: 13px;
            line-height: 1.8;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .review-stars-large {
            color: #f4b400;
            font-size: 25px;
            letter-spacing: 3px;
        }

        .review-moderation-button {
            min-width: 115px;
            font-size: 12px;
            font-weight: 800;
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
                <div class="admin-topbar-title">Review Details</div>
            </div>

            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
                <strong><?= e($_SESSION['admin_username'] ?? 'Administrator') ?></strong>
            </div>
        </header>

        <div class="admin-content">

            <div class="review-detail-heading">
                <div>
                    <h1>Review #<?= (int)$review['id'] ?></h1>
                    <p>Review information and moderation controls.</p>
                </div>

                <a href="index.php" class="btn btn-light border btn-sm">
                    ← Back to Reviews
                </a>
            </div>

            <?php if (!empty($_GET['message'])): ?>
                <div class="alert alert-success"><?= e($_GET['message']) ?></div>
            <?php endif; ?>

            <?php if (!empty($_GET['error'])): ?>
                <div class="alert alert-danger"><?= e($_GET['error']) ?></div>
            <?php endif; ?>

            <div class="row g-4">

                <div class="col-lg-8">

                    <div class="review-detail-card">
                        <div class="review-detail-card-header">
                            <h5>Customer Review</h5>
                        </div>

                        <div class="review-detail-card-body">

                            <div class="review-detail-item">
                                <div class="review-detail-label">Customer Name</div>
                                <div class="review-detail-value">
                                    <?= e($review['customer_name']) ?>
                                </div>
                            </div>

                            <div class="review-detail-item">
                                <div class="review-detail-label">Rating</div>
                                <div>
                                    <span class="review-stars-large">
                                        <?= str_repeat('★', (int)$review['rating']) ?>
                                    </span>
                                    <span class="text-muted small">
                                        <?= (int)$review['rating'] ?> out of 5
                                    </span>
                                </div>
                            </div>

                            <div class="review-detail-item">
                                <div class="review-detail-label">Review Content</div>

                                <div class="review-full-text">
                                    <?= e($review['review_text'] ?: 'The customer did not provide a written comment.') ?>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Review Status</div>
                                    <div class="review-detail-value">
                                        <span class="admin-badge status-<?= e($review['review_status']) ?>">
                                            <?= e(ucfirst($review['review_status'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Submitted Date</div>
                                    <div class="review-detail-value">
                                        <?= $review['created_at'] ? e(date('d M Y, h:i A', strtotime($review['created_at']))) : '—' ?>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="review-detail-card">
                        <div class="review-detail-card-header">
                            <h5>Related Booking</h5>
                        </div>

                        <div class="review-detail-card-body">
                            <div class="row">

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Booking Reference</div>
                                    <div class="review-detail-value">
                                        <?= e($review['booking_reference'] ?? 'Unavailable') ?>
                                    </div>
                                </div>

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Booking Status</div>
                                    <div class="review-detail-value">
                                        <?= e(ucfirst(str_replace('_', ' ', $review['booking_status'] ?? 'Unavailable'))) ?>
                                    </div>
                                </div>

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Booking Date</div>
                                    <div class="review-detail-value">
                                        <?= !empty($review['booking_date']) ? e(date('d M Y', strtotime($review['booking_date']))) : '—' ?>
                                    </div>
                                </div>

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Booking Time</div>
                                    <div class="review-detail-value">
                                        <?= !empty($review['booking_time']) ? e(date('h:i A', strtotime($review['booking_time']))) : '—' ?>
                                    </div>
                                </div>

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Vehicle Type</div>
                                    <div class="review-detail-value">
                                        <?= e($review['vehicle_type'] ?? '—') ?>
                                    </div>
                                </div>

                                <div class="col-md-6 review-detail-item">
                                    <div class="review-detail-label">Vehicle Registration</div>
                                    <div class="review-detail-value">
                                        <?= e($review['vehicle_registration_number'] ?? '—') ?>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="review-detail-card">
                        <div class="review-detail-card-header">
                            <h5>Service Provider</h5>
                        </div>

                        <div class="review-detail-card-body">

                            <div class="review-detail-item">
                                <div class="review-detail-label">Business Name</div>
                                <div class="review-detail-value">
                                    <?= e($review['business_name'] ?? 'Provider unavailable') ?>
                                </div>
                            </div>

                            <div class="review-detail-item">
                                <div class="review-detail-label">Contact Number</div>
                                <div class="review-detail-value">
                                    <?= e($review['contact_number'] ?? '—') ?>
                                </div>
                            </div>

                            <div class="review-detail-item">
                                <div class="review-detail-label">Email</div>
                                <div class="review-detail-value">
                                    <?= e($review['provider_email'] ?? '—') ?>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="review-detail-card">
                        <div class="review-detail-card-header">
                            <h5>Review Moderation</h5>
                        </div>

                        <div class="review-detail-card-body">

                            <p class="text-muted small mb-3">
                                Change how this review appears on the customer-facing website.
                            </p>

                            <form method="POST" action="action.php" class="d-grid gap-2">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION['admin_review_csrf']) ?>">

                                <input type="hidden" name="review_id"
                                       value="<?= (int)$review['id'] ?>">

                                <button
                                    type="submit"
                                    name="action"
                                    value="published"
                                    class="btn btn-success review-moderation-button"
                                    <?= $review['review_status'] === 'published' ? 'disabled' : '' ?>
                                >
                                    Publish Review
                                </button>

                                <button
                                    type="submit"
                                    name="action"
                                    value="hidden"
                                    class="btn btn-warning review-moderation-button"
                                    <?= $review['review_status'] === 'hidden' ? 'disabled' : '' ?>
                                >
                                    Hide Review
                                </button>

                                <button
                                    type="submit"
                                    name="action"
                                    value="flagged"
                                    class="btn btn-outline-danger review-moderation-button"
                                    <?= $review['review_status'] === 'flagged' ? 'disabled' : '' ?>
                                >
                                    Flag Review
                                </button>

                            </form>

                            <hr>

                            <div class="small text-muted">
                                Reviews are retained in the database. Moderation changes only update their visibility status.
                            </div>

                        </div>
                    </div>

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
