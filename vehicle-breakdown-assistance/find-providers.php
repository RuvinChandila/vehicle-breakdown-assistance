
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

$location = $_SESSION['customer_location'] ?? null;

if (
    !$location ||
    !isset($location['latitude'], $location['longitude'])
) {
    header('Location: ' . BASE_URL . '/location.php');
    exit;
}

$services = $pdo->query("
    SELECT id, service_name
    FROM services
    WHERE status = 'active'
    ORDER BY service_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Find Nearby Assistance | RoadRescue';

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

<main class="provider-search-page">

    <div class="container-fluid px-lg-5 py-4">

        <div class="provider-heading">
            <div>
                <h1>Find Nearby Assistance</h1>

                <p>
                    Find trusted breakdown assistance providers near your location.
                </p>
            </div>

            <a
                href="<?= BASE_URL ?>/location.php"
                class="change-location-link"
            >
                <i class="bi bi-geo-alt"></i>
                Change Location
            </a>
        </div>

        <div class="search-location-banner">
            <div class="location-banner-icon">
                <i class="bi bi-geo-alt-fill"></i>
            </div>

            <div>
                <small>SEARCHING FROM YOUR LOCATION</small>
                <h6 id="customerLocation">
                    <?= e($location['address'] ?? 'Selected location') ?>
                </h6>
                <span>
                    <?= e(number_format((float)$location['latitude'], 6)) ?>,
                    <?= e(number_format((float)$location['longitude'], 6)) ?>
                </span>
            </div>
        </div>

        <div class="provider-search-layout">

            <!-- FILTERS AND RESULTS -->
            <section class="provider-results-panel">

                <div class="provider-filter-card">

                    <div class="filter-heading">
                        <h5>Find a service</h5>
                        <span>REFINE YOUR SEARCH</span>
                    </div>

                    <div class="filter-group">
                        <label for="serviceFilter">Service category</label>

                        <select id="serviceFilter">
                            <option value="">All services</option>

                            <?php foreach ($services as $service): ?>
                                <option value="<?= (int)$service['id'] ?>">
                                    <?= e($service['service_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="radiusFilter">Search within</label>

                        <select id="radiusFilter">
                            <option value="5">5 km</option>
                            <option value="10" selected>10 km</option>
                            <option value="15">15 km</option>
                            <option value="25">25 km</option>
                            <option value="50">50 km</option>
                            <option value="100">100 km</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="sortFilter">Sort by</label>

                        <select id="sortFilter">
                            <option value="nearest" selected>Nearest first</option>
                            <option value="rating">Highest rated first</option>
                            <option value="name_asc">A – Z</option>
                            <option value="name_desc">Z – A</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="ratingFilter">Minimum rating</label>

                        <select id="ratingFilter">
                            <option value="0" selected>Any rating</option>
                            <option value="3">3 stars &amp; up</option>
                            <option value="4">4 stars &amp; up</option>
                            <option value="5">5 stars</option>
                        </select>
                    </div>

                    <button type="button" id="searchProvidersBtn">
                        <i class="bi bi-search"></i>
                        Search Providers
                    </button>

                </div>

                <div class="results-heading">
                    <div>
                        <h5>Nearby Providers</h5>
                        <p id="resultsDescription">Searching for available providers...</p>
                    </div>

                    <span class="results-count" id="resultsCount">0</span>
                </div>

                <div id="providerResults" class="provider-results">
                    <div class="provider-loading">
                        <div class="spinner-border text-danger"></div>
                        <p>Finding nearby service providers...</p>
                    </div>
                </div>

            </section>

            <!-- MAP -->
            <section class="provider-map-panel">

                <div class="map-panel-heading">
                    <div>
                        <h5>Provider Locations</h5>
                        <p>Explore assistance providers on the map.</p>
                    </div>

                    <span class="map-live-label">
                        <span></span> MAP VIEW
                    </span>
                </div>

                <div id="providerMap"></div>

                <div class="map-legend">
                    <span>
                        <i class="legend-customer"></i>
                        Your location
                    </span>

                    <span>
                        <i class="legend-provider"></i>
                        Service provider
                    </span>
                </div>

            </section>

        </div>

    </div>

</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
window.ROADRESCUE_SEARCH = {
    baseUrl: <?= json_encode(BASE_URL) ?>,
    latitude: <?= json_encode((float)$location['latitude']) ?>,
    longitude: <?= json_encode((float)$location['longitude']) ?>,
    address: <?= json_encode($location['address'] ?? '') ?>
};
</script>

<script src="<?= BASE_URL ?>/assets/js/provider-search.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
