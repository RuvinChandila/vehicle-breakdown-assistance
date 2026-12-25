
<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    exit('Database connection not found.');
}

$providerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$providerId || $providerId < 1) {
    header('Location: ' . BASE_URL . '/find-providers.php');
    exit;
}

// Retrieve provider details.
// Only approved and active providers can be viewed.
$stmt = $pdo->prepare("
    SELECT
        id,
        business_name,
        owner_name,
        contact_number,
        email,
        address,
        province,
        district,
        city,
        latitude,
        longitude,
        description
    FROM service_providers
    WHERE id = :id
      AND registration_status = 'approved'
      AND availability_status = 'active'
    LIMIT 1
");

$stmt->execute([':id' => $providerId]);

$provider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    http_response_code(404);
    $pageTitle = 'Provider Not Found | RoadRescue';

    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/navbar.php';
    ?>

    <main class="provider-detail-page">
        <div class="container py-5">
            <div class="provider-not-found">
                <div class="not-found-icon">
                    <i class="bi bi-exclamation-circle"></i>
                </div>

                <h2>Provider Not Found</h2>

                <p>
                    This provider is unavailable or is no longer accepting
                    assistance requests.
                </p>

                <a href="<?= BASE_URL ?>/find-providers.php"
                   class="detail-primary-btn">
                    Find Other Providers
                </a>
            </div>
        </div>
    </main>

    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Retrieve the provider's active services.
$serviceStmt = $pdo->prepare("
    SELECT
        s.id,
        s.service_name,
        s.description
    FROM provider_services ps
    INNER JOIN services s
        ON s.id = ps.service_id
    WHERE ps.provider_id = :provider_id
      AND s.status = 'active'
    ORDER BY s.service_name ASC
");

$serviceStmt->execute([
    ':provider_id' => $providerId
]);

$providerServices = $serviceStmt->fetchAll(PDO::FETCH_ASSOC);

// Rating summary and published reviews.
$ratingStmt = $pdo->prepare("
    SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
    FROM reviews
    WHERE provider_id = ? AND review_status = 'published'
");
$ratingStmt->execute([$providerId]);
$ratingSummary = $ratingStmt->fetch(PDO::FETCH_ASSOC);
$avgRating = (float)($ratingSummary['avg_rating'] ?? 0);
$reviewCount = (int)($ratingSummary['review_count'] ?? 0);

$reviewStmt = $pdo->prepare("
    SELECT customer_name, rating, review_text, created_at
    FROM reviews
    WHERE provider_id = ? AND review_status = 'published'
    ORDER BY created_at DESC
    LIMIT 20
");
$reviewStmt->execute([$providerId]);
$providerReviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

// Distance from the customer's saved location (if any).
$distanceKm = null;
$savedLocation = $_SESSION['customer_location'] ?? null;

if ($savedLocation && isset($savedLocation['latitude'], $savedLocation['longitude'])) {
    $lat1 = deg2rad((float)$savedLocation['latitude']);
    $lat2 = deg2rad((float)$provider['latitude']);
    $dLon = deg2rad((float)$provider['longitude'] - (float)$savedLocation['longitude']);
    $cos = sin($lat1) * sin($lat2) + cos($lat1) * cos($lat2) * cos($dLon);
    $distanceKm = 6371 * acos(max(-1, min(1, $cos)));
}

$pageTitle = $provider['business_name'] . ' | RoadRescue';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

?>

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

<link
    rel="stylesheet"
    href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet"
>

<main class="provider-detail-page">

    <div class="container py-4">

        <a href="<?= BASE_URL ?>/find-providers.php"
           class="back-to-search">
            <i class="bi bi-arrow-left"></i>
            Back to Nearby Providers
        </a>

        <!-- Provider header -->
        <section class="provider-profile-header">

            <div class="profile-business-icon">
                <i class="bi bi-tools"></i>
            </div>

            <div class="profile-business-info">

                <div class="verified-label">
                    <i class="bi bi-patch-check-fill"></i>
                    Verified Service Provider
                </div>

                <h1><?= e($provider['business_name']) ?></h1>

                <p>
                    <i class="bi bi-geo-alt"></i>

                    <?= e(implode(', ', array_filter([
                        $provider['city'],
                        $provider['district'],
                        $provider['province']
                    ]))) ?>
                </p>

            </div>

            <div class="profile-rating">
                <?php if ($reviewCount > 0): ?>
                    <strong>★ <?= e(number_format($avgRating, 1)) ?></strong>
                    <small><?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?></small>
                <?php else: ?>
                    <small>No reviews yet</small>
                <?php endif; ?>

                <?php if ($distanceKm !== null): ?>
                    <small><?= e(number_format($distanceKm, 1)) ?> km from you</small>
                <?php endif; ?>
            </div>

            <div class="profile-status">
                <span></span>
                Available
            </div>

        </section>

        <div class="provider-detail-grid">

            <!-- Main information -->
            <div class="provider-detail-main">

                <section class="detail-section">

                    <div class="section-heading">
                        <h4>About This Provider</h4>
                        <span>BUSINESS INFORMATION</span>
                    </div>

                    <p class="provider-description">
                        <?= nl2br(e(
                            $provider['description']
                            ?: 'This service provider has not added a business description yet.'
                        )) ?>
                    </p>

                </section>

                <section class="detail-section">

                    <div class="section-heading">
                        <h4>Services Offered</h4>
                        <span><?= count($providerServices) ?> SERVICES</span>
                    </div>

                    <?php if (!empty($providerServices)): ?>

                        <div class="provider-services-grid">

                            <?php foreach ($providerServices as $service): ?>

                                <div class="detail-service-card">

                                    <div class="detail-service-icon">
                                        <i class="bi bi-check-circle-fill"></i>
                                    </div>

                                    <div>
                                        <h6><?= e($service['service_name']) ?></h6>

                                        <p>
                                            <?= e(
                                                $service['description']
                                                ?: 'Professional assistance available.'
                                            ) ?>
                                        </p>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="empty-services">
                            No active services are currently listed.
                        </p>

                    <?php endif; ?>

                </section>

                <section class="detail-section" id="reviews">

                    <div class="section-heading">
                        <h4>Customer Reviews</h4>
                        <span><?= $reviewCount ?> REVIEWS</span>
                    </div>

                    <?php if (empty($providerReviews)): ?>

                        <p class="empty-services">
                            No reviews yet. Reviews appear after completed bookings.
                        </p>

                    <?php else: ?>

                        <?php foreach ($providerReviews as $review): ?>

                            <article class="provider-review">
                                <div class="provider-review-head">
                                    <strong><?= e($review['customer_name']) ?></strong>
                                    <span class="provider-review-stars"
                                          aria-label="<?= (int)$review['rating'] ?> out of 5">
                                        <?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?>
                                    </span>
                                    <small><?= e(date('d M Y', strtotime($review['created_at']))) ?></small>
                                </div>

                                <?php if (!empty($review['review_text'])): ?>
                                    <p><?= nl2br(e($review['review_text'])) ?></p>
                                <?php endif; ?>
                            </article>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </section>

                <section class="detail-section">

                    <div class="section-heading">
                        <h4>Provider Location</h4>
                        <span>MAP LOCATION</span>
                    </div>

                    <div id="providerDetailMap"></div>

                    <p class="detail-address">
                        <i class="bi bi-geo-alt-fill"></i>
                        <?= e($provider['address']) ?>
                    </p>

                </section>

            </div>

            <!-- Contact information -->
            <aside class="provider-detail-sidebar">

                <div class="contact-card">

                    <h4>Contact Provider</h4>

                    <p>
                        Contact this business directly for breakdown
                        assistance information.
                    </p>

                    <div class="contact-detail-item">
                        <div class="contact-detail-icon">
                            <i class="bi bi-telephone-fill"></i>
                        </div>

                        <div>
                            <small>PHONE NUMBER</small>
                            <strong><?= e($provider['contact_number']) ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($provider['email'])): ?>

                        <div class="contact-detail-item">
                            <div class="contact-detail-icon">
                                <i class="bi bi-envelope-fill"></i>
                            </div>

                            <div>
                                <small>EMAIL ADDRESS</small>
                                <strong><?= e($provider['email']) ?></strong>
                            </div>
                        </div>

                    <?php endif; ?>

                    <div class="contact-detail-item">
                        <div class="contact-detail-icon">
                            <i class="bi bi-person-fill"></i>
                        </div>

                        <div>
                            <small>BUSINESS OWNER</small>
                            <strong><?= e($provider['owner_name']) ?></strong>
                        </div>
                    </div>

                    <div class="contact-detail-item">
                        <div class="contact-detail-icon">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>

                        <div>
                            <small>BUSINESS ADDRESS</small>
                            <strong><?= e($provider['address']) ?></strong>
                        </div>
                    </div>

                    <a
                        href="tel:<?= e($provider['contact_number']) ?>"
                        class="detail-primary-btn"
                    >
                        <i class="bi bi-telephone"></i>
                        Call Provider
                    </a>

                    <a href="<?= BASE_URL ?>/booking.php?provider_id=<?= (int)$provider['id'] ?>"
                        class="provider-book-btn">
                            Book Assistance
                    </a>

                    <div class="contact-note">
                        <i class="bi bi-info-circle"></i>
                        Please confirm service availability and pricing
                        directly with the provider.
                    </div>

                </div>

            </aside>

        </div>

    </div>

</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const latitude = <?= json_encode((float)$provider['latitude']) ?>;
    const longitude = <?= json_encode((float)$provider['longitude']) ?>;
    const businessName = <?= json_encode(
        $provider['business_name'],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const map = L.map('providerDetailMap').setView(
        [latitude, longitude],
        16
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    const businessPopup = document.createElement('strong');
    businessPopup.textContent = businessName;

    L.marker([latitude, longitude])
        .addTo(map)
        .bindPopup(businessPopup)
        .openPopup();

});

</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
