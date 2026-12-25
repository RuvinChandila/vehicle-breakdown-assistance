
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$rating = trim($_GET['rating'] ?? '');

$allowedStatuses = ['published', 'hidden', 'flagged'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

if ($rating !== '' && (!ctype_digit($rating) || (int)$rating < 1 || (int)$rating > 5)) {
    $rating = '';
}

if (empty($_SESSION['admin_review_csrf'])) {
    $_SESSION['admin_review_csrf'] = bin2hex(random_bytes(32));
}

$sql = "
    SELECT
        r.id,
        r.booking_id,
        r.customer_id,
        r.provider_id,
        r.customer_name,
        r.rating,
        r.review_text,
        r.review_status,
        r.created_at,
        b.booking_reference,
        sp.business_name
    FROM reviews r
    LEFT JOIN bookings b ON b.id = r.booking_id
    LEFT JOIN service_providers sp ON sp.id = r.provider_id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            r.customer_name LIKE :search1
            OR sp.business_name LIKE :search2
            OR r.review_text LIKE :search3
            OR b.booking_reference LIKE :search4
        )
    ";

    $term = '%' . $search . '%';
    $params['search1'] = $term;
    $params['search2'] = $term;
    $params['search3'] = $term;
    $params['search4'] = $term;
}

if ($status !== '') {
    $sql .= " AND r.review_status = :status";
    $params['status'] = $status;
}

if ($rating !== '') {
    $sql .= " AND r.rating = :rating";
    $params['rating'] = (int)$rating;
}

$sql .= " ORDER BY r.created_at DESC, r.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$publishedReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE review_status = 'published'")->fetchColumn();
$hiddenReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE review_status = 'hidden'")->fetchColumn();
$flaggedReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE review_status = 'flagged'")->fetchColumn();

$pageTitle = 'Review Management';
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
        .review-page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .review-page-heading h1 {
            color: #172033;
            font-size: 24px;
            font-weight: 850;
            margin-bottom: 6px;
        }

        .review-page-heading p {
            color: #8792a5;
            font-size: 13px;
            margin: 0;
        }

        .review-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 22px;
        }

        .review-stat-card {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 19px;
        }

        .review-stat-card span {
            display: block;
            color: #8792a5;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .review-stat-card strong {
            display: block;
            color: #172033;
            font-size: 25px;
            font-weight: 850;
        }

        .review-filter {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .review-filter .form-control,
        .review-filter .form-select {
            min-height: 42px;
            font-size: 12px;
        }

        .review-customer {
            color: #172033;
            font-weight: 800;
        }

        .review-subtext {
            color: #929bad;
            font-size: 10px;
            margin-top: 4px;
        }

        .review-stars {
            color: #f4b400;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        .review-text-preview {
            max-width: 280px;
            color: #667085;
            font-size: 12px;
            line-height: 1.5;
        }

        .review-actions a {
            font-size: 11px;
            font-weight: 750;
            text-decoration: none;
        }

        .review-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .review-empty {
            padding: 45px 15px;
            text-align: center;
            color: #8792a5;
        }

        @media (max-width: 900px) {
            .review-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 480px) {
            .review-stats {
                grid-template-columns: 1fr;
            }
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
                <div class="admin-topbar-title">Review Management</div>
            </div>

            <div class="admin-topbar-right">
                <span><span class="admin-status-dot"></span> System Online</span>
                <strong><?= e($_SESSION['admin_username'] ?? 'Administrator') ?></strong>
            </div>
        </header>

        <div class="admin-content">

            <div class="review-page-heading">
                <div>
                    <h1>Customer Reviews</h1>
                    <p>Monitor and manage customer feedback about service providers.</p>
                </div>
            </div>

            <?php if (!empty($_GET['message'])): ?>
                <div class="alert alert-success">
                    <?= e($_GET['message']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <?= e($_GET['error']) ?>
                </div>
            <?php endif; ?>

            <div class="review-stats">
                <div class="review-stat-card">
                    <span>Total Reviews</span>
                    <strong><?= number_format($totalReviews) ?></strong>
                </div>

                <div class="review-stat-card">
                    <span>Published</span>
                    <strong><?= number_format($publishedReviews) ?></strong>
                </div>

                <div class="review-stat-card">
                    <span>Hidden</span>
                    <strong><?= number_format($hiddenReviews) ?></strong>
                </div>

                <div class="review-stat-card">
                    <span>Flagged</span>
                    <strong><?= number_format($flaggedReviews) ?></strong>
                </div>
            </div>

            <div class="review-filter">
                <form method="GET" action="">
                    <div class="row g-3 align-items-end">

                        <div class="col-lg-5">
                            <label class="form-label">Search Reviews</label>
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Customer, provider, review or booking reference"
                                value="<?= e($search) ?>"
                            >
                        </div>

                        <div class="col-lg-3">
                            <label class="form-label">Review Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="hidden" <?= $status === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                                <option value="flagged" <?= $status === 'flagged' ? 'selected' : '' ?>>Flagged</option>
                            </select>
                        </div>

                        <div class="col-lg-2">
                            <label class="form-label">Rating</label>
                            <select name="rating" class="form-select">
                                <option value="">All Ratings</option>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?= $i ?>" <?= $rating === (string)$i ? 'selected' : '' ?>>
                                        <?= $i ?> Star<?= $i > 1 ? 's' : '' ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-lg-2 d-flex gap-2">
                            <button type="submit" class="btn btn-danger w-100">Filter</button>
                            <a href="index.php" class="btn btn-light border w-100">Reset</a>
                        </div>

                    </div>
                </form>
            </div>

            <div class="admin-panel">

                <div class="admin-panel-header">
                    <div>
                        <h5 class="mb-1">Review Records</h5>
                        <small class="text-muted"><?= count($reviews) ?> review(s) found</small>
                    </div>
                </div>

                <div class="admin-panel-body p-0">

                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Service Provider</th>
                                    <th>Booking</th>
                                    <th>Rating</th>
                                    <th>Review</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($reviews)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="review-empty">
                                                <h6>No reviews found</h6>
                                                <p class="mb-0">Try changing your search or filter criteria.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>

                                    <?php foreach ($reviews as $review): ?>
                                        <tr>
                                            <td>
                                                <div class="review-customer">
                                                    <?= e($review['customer_name']) ?>
                                                </div>
                                                <div class="review-subtext">
                                                    Review #<?= (int)$review['id'] ?>
                                                </div>
                                            </td>

                                            <td>
                                                <?= e($review['business_name'] ?? 'Provider unavailable') ?>
                                            </td>

                                            <td>
                                                <?= e($review['booking_reference'] ?? 'Booking unavailable') ?>
                                            </td>

                                            <td>
                                                <span class="review-stars">
                                                    <?= str_repeat('★', (int)$review['rating']) ?>
                                                </span>
                                                <span class="text-muted small">
                                                    (<?= (int)$review['rating'] ?>/5)
                                                </span>
                                            </td>

                                            <td>
                                                <div class="review-text-preview">
                                                    <?php
                                                    $preview = trim($review['review_text'] ?? '');
                                                    echo e($preview === '' ? 'No written comment' : mb_strimwidth($preview, 0, 90, '...'));
                                                    ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="admin-badge status-<?= e($review['review_status']) ?>">
                                                    <?= e(ucfirst($review['review_status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= $review['created_at'] ? e(date('d M Y', strtotime($review['created_at']))) : '—' ?>
                                            </td>

                                            <td>
                                                <div class="review-actions">
                                                    <a href="view.php?id=<?= (int)$review['id'] ?>">View</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>
                        </table>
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
