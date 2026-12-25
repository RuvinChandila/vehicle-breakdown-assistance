
<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Select Your Location | RoadRescue';

$currentLocation = $_SESSION['customer_location'] ?? null;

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

<main class="location-page">
    <div class="container py-5">

        <div class="location-heading text-center mb-4">

            <h1>Where do you need assistance?</h1>

            <p>
                Select your current location so we can help you find
                nearby breakdown assistance providers.
            </p>
        </div>

        <div class="location-card">

            <div class="location-toolbar">
                <div class="location-search">
                    <input
                        type="text"
                        id="addressSearch"
                        placeholder="Search your location or address..."
                    >

                    <button type="button" id="searchLocationBtn">
                        Search
                    </button>
                </div>

                <button
                    type="button"
                    class="current-location-btn"
                    id="detectLocationBtn"
                >
                    <span>◎</span> Use My Current Location
                </button>
            </div>

            <div id="locationMap"></div>

            <div class="location-information">

                <div class="selected-location">
                    <div class="location-icon">⌖</div>

                    <div>
                        <small>SELECTED LOCATION</small>

                        <h5 id="selectedAddress">
                            No location selected
                        </h5>

                        <p id="coordinates">
                            Select a location on the map.
                        </p>
                    </div>
                </div>

                <div id="locationMessage" class="location-message"></div>

                <button
                    type="button"
                    id="saveLocationBtn"
                    class="save-location-btn"
                    disabled
                >
                    Confirm This Location
                </button>

            </div>
        </div>

        <div class="location-note">
            <strong>How it works:</strong>
            You can allow location access, search for an address,
            or click anywhere on the map to select your breakdown location.
        </div>

    </div>
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
window.ROADRESCUE_LOCATION = {
    baseUrl: <?= json_encode(BASE_URL) ?>,
    csrfToken: <?= json_encode(customer_csrf_token()) ?>,
    savedLocation: <?= json_encode($currentLocation) ?>
};
</script>

<script src="<?= BASE_URL ?>/assets/js/location.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
