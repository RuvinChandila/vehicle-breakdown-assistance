
<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$services = $pdo->query("
    SELECT id, service_name
    FROM services
    WHERE status = 'active'
    ORDER BY service_name
")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$success = false;

$old = [
    'business_name' => '',
    'registration_number' => '',
    'owner_name' => '',
    'contact_number' => '',
    'email' => '',
    'address' => '',
    'province' => '',
    'district' => '',
    'city' => '',
    'latitude' => '',
    'longitude' => '',
    'description' => ''
];

$oldServices = [];

/*
|--------------------------------------------------------------------------
| Sri Lanka approximate geographical limits
|--------------------------------------------------------------------------
| These limits provide a server-side preliminary check.
| The map also verifies the country using OpenStreetMap reverse geocoding.
*/

function is_within_sri_lanka_bounds($latitude, $longitude): bool
{
    return (
        $latitude >= 5.85 &&
        $latitude <= 9.85 &&
        $longitude >= 79.45 &&
        $longitude <= 82.05
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_customer_csrf()) {
        $errors[] = 'Your session has expired. Please refresh the page.';
    }

    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    $old['contact_number'] = normalize_mobile($old['contact_number']);

    $oldServices = array_values(array_unique(array_map(
        'intval',
        (array)($_POST['services'] ?? [])
    )));

    $limits = [
        'business_name' => 150,
        'registration_number' => 100,
        'owner_name' => 150,
        'email' => 150,
        'address' => 500,
        'province' => 100,
        'district' => 100,
        'city' => 100,
        'description' => 2000
    ];

    // Required fields
    foreach (['business_name', 'owner_name', 'contact_number', 'address'] as $required) {

        if ($old[$required] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $required)) . ' is required.';
        }
    }

    // Character limits
    foreach ($limits as $key => $max) {

        if (mb_strlen($old[$key]) > $max) {
            $errors[] = ucfirst(str_replace('_', ' ', $key))
                . " must not exceed {$max} characters.";
        }
    }

    // Sri Lankan mobile or landline number
    if (!preg_match('/^(?:\+94|0)[1-9][0-9]{8}$/', $old['contact_number'])) {
        $errors[] = 'Enter a valid Sri Lankan contact number, e.g. 0771234567.';
    }

    // Email validation
    if ($old['email'] !== '' && !valid_email($old['email'])) {
        $errors[] = 'Enter a valid email address.';
    }

    // Coordinate validation
    if (
        $old['latitude'] === '' ||
        $old['longitude'] === '' ||
        !is_numeric($old['latitude']) ||
        !is_numeric($old['longitude'])
    ) {

        $errors[] = 'Select your business location on the map or enter valid coordinates.';

    } else {

        $latitude = (float)$old['latitude'];
        $longitude = (float)$old['longitude'];

        if (
            $latitude < -90 ||
            $latitude > 90 ||
            $longitude < -180 ||
            $longitude > 180
        ) {

            $errors[] = 'Enter valid latitude and longitude values.';

        } elseif (!is_within_sri_lanka_bounds($latitude, $longitude)) {

            $errors[] = 'Your business location must be within Sri Lanka.';
        }
    }

    // Services must exist and be active
    $validIds = array_map('intval', array_column($services, 'id'));

    $oldServices = array_values(array_intersect(
        $oldServices,
        $validIds
    ));

    if (!$oldServices) {
        $errors[] = 'Select at least one service you provide.';
    }

    // Optional registration document
    $docName = null;
    $docPath = null;
    $file = $_FILES['document'] ?? null;

    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'The document could not be uploaded.';

        } elseif ($file['size'] > 3 * 1024 * 1024) {

            $errors[] = 'The document must be 3 MB or smaller.';

        } else {

            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

            $extensions = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png'
            ];

            if (!isset($extensions[$mime])) {

                $errors[] = 'Document must be a PDF, JPG or PNG file.';

            } else {

                $docPath = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];

                $docName = mb_substr(
                    preg_replace('/[^\p{L}\p{N} ._-]/u', '', basename($file['name'])),
                    0,
                    200
                ) ?: 'document';
            }
        }
    }

    // Save registration
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // New registrations are always pending and inactive.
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
                    availability_status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    'pending',
                    'inactive'
                )
            ");

            $stmt->execute([
                $old['business_name'],
                $old['registration_number'] ?: null,
                $old['owner_name'],
                $old['contact_number'],
                $old['email'] ?: null,
                $old['address'],
                $old['province'] ?: null,
                $old['district'] ?: null,
                $old['city'] ?: null,
                (float)$old['latitude'],
                (float)$old['longitude'],
                $old['description'] ?: null
            ]);

            $providerId = (int)$pdo->lastInsertId();

            // Save selected services
            $link = $pdo->prepare("
                INSERT INTO provider_services (provider_id, service_id)
                VALUES (?, ?)
            ");

            foreach ($oldServices as $serviceId) {
                $link->execute([$providerId, $serviceId]);
            }

            // Save optional document
            if ($docPath !== null) {

                $dir = __DIR__ . '/uploads/provider-documents';

                if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                    throw new RuntimeException('Upload folder is not writable.');
                }

                if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $docPath)) {
                    throw new RuntimeException('Unable to store the document.');
                }

                $pdo->prepare("
                    INSERT INTO provider_documents
                        (provider_id, document_name, document_path)
                    VALUES (?, ?, ?)
                ")->execute([
                    $providerId,
                    $docName,
                    $docPath
                ]);
            }

            $pdo->commit();

            $success = true;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (
                $docPath !== null &&
                is_file(__DIR__ . '/uploads/provider-documents/' . $docPath)
            ) {
                unlink(__DIR__ . '/uploads/provider-documents/' . $docPath);
            }

            error_log('Provider registration error: ' . $e->getMessage());

            $errors[] = 'Unable to submit your registration. Please try again.';
        }
    }
}

$pageTitle = 'Register Your Business';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

function pv($key)
{
    global $old;
    return e($old[$key] ?? '');
}
?>

<main class="py-5">

    <div class="container" style="max-width: 760px;">

        <h1 class="h3 fw-bold mb-2">
            Register as a Service Provider
        </h1>

        <p class="text-secondary mb-4">
            Submit your business details. An administrator will verify them and
            contact you before your business appears in customer searches.
        </p>

        <?php if ($success): ?>

            <div class="alert alert-success">
                Thank you! Your registration was submitted and is
                <strong>pending approval</strong>. We will contact you to verify
                your details.
            </div>

        <?php else: ?>

            <?php if ($errors): ?>

                <div class="alert alert-danger">

                    <ul class="mb-0">

                        <?php foreach ($errors as $err): ?>

                            <li><?= e($err) ?></li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                enctype="multipart/form-data"
                class="card card-body shadow-sm border-0"
                id="providerRegistrationForm"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(customer_csrf_token()) ?>"
                >

                <div class="row g-3">

                    <!-- BUSINESS NAME -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Business name *
                        </label>

                        <input
                            class="form-control"
                            name="business_name"
                            maxlength="150"
                            required
                            value="<?= pv('business_name') ?>"
                        >

                    </div>

                    <!-- REGISTRATION NUMBER -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Business registration number
                        </label>

                        <input
                            class="form-control"
                            name="registration_number"
                            maxlength="100"
                            value="<?= pv('registration_number') ?>"
                        >

                    </div>

                    <!-- OWNER NAME -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Owner name *
                        </label>

                        <input
                            class="form-control"
                            name="owner_name"
                            maxlength="150"
                            required
                            value="<?= pv('owner_name') ?>"
                        >

                    </div>

                    <!-- CONTACT NUMBER -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Contact number *
                        </label>

                        <input
                            class="form-control"
                            name="contact_number"
                            type="tel"
                            maxlength="20"
                            required
                            value="<?= pv('contact_number') ?>"
                        >

                    </div>

                    <!-- EMAIL -->

                    <div class="col-12">

                        <label class="form-label">
                            Email
                        </label>

                        <input
                            class="form-control"
                            name="email"
                            type="email"
                            maxlength="150"
                            value="<?= pv('email') ?>"
                        >

                    </div>

                    <!-- ADDRESS -->

                    <div class="col-12">

                        <label class="form-label">
                            Business address *
                        </label>

                        <input
                            class="form-control"
                            name="address"
                            maxlength="500"
                            required
                            value="<?= pv('address') ?>"
                        >

                    </div>

                    <!-- PROVINCE -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Province
                        </label>

                        <input
                            class="form-control"
                            name="province"
                            maxlength="100"
                            value="<?= pv('province') ?>"
                        >

                    </div>

                    <!-- DISTRICT -->

                    <div class="col-md-4">

                        <label class="form-label">
                            District
                        </label>

                        <input
                            class="form-control"
                            name="district"
                            maxlength="100"
                            value="<?= pv('district') ?>"
                        >

                    </div>

                    <!-- CITY -->

                    <div class="col-md-4">

                        <label class="form-label">
                            City / area
                        </label>

                        <input
                            class="form-control"
                            name="city"
                            maxlength="100"
                            value="<?= pv('city') ?>"
                        >

                    </div>

                    <!-- LOCATION COORDINATES -->

                    <div class="col-md-5">

                        <label class="form-label">
                            Latitude *
                        </label>

                        <input
                            class="form-control"
                            type="number"
                            step="any"
                            id="latitude"
                            name="latitude"
                            required
                            value="<?= pv('latitude') ?>"
                        >

                    </div>

                    <div class="col-md-5">

                        <label class="form-label">
                            Longitude *
                        </label>

                        <input
                            class="form-control"
                            type="number"
                            step="any"
                            id="longitude"
                            name="longitude"
                            required
                            value="<?= pv('longitude') ?>"
                        >

                    </div>

                    <div class="col-md-2 d-flex align-items-end">

                        <button
                            type="button"
                            class="btn btn-outline-secondary w-100"
                            id="useMyLocation"
                        >
                            Use mine
                        </button>

                    </div>

                    <!-- MAP -->

                    <div class="col-12">

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">

                            <label class="form-label fw-bold mb-0">
                                Select Your Business Location on the Map
                            </label>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                id="clearMapLocation"
                            >
                                Clear Location
                            </button>

                        </div>

                        <p class="text-secondary small mb-2">
                            Click on the map to select your business location.
                            You can also drag the marker to adjust its position.
                            Only locations in Sri Lanka are accepted.
                        </p>

                        <div
                            id="providerLocationMap"
                            style="
                                height: 400px;
                                width: 100%;
                                border-radius: 12px;
                                border: 1px solid #dee2e6;
                                z-index: 1;
                            "
                        ></div>

                        <div
                            id="mapLocationMessage"
                            class="alert alert-info mt-2 py-2 small mb-0"
                            role="status"
                            aria-live="polite"
                        >
                            Select your business location on the map.
                        </div>

                    </div>

                    <!-- SERVICES -->

                    <div class="col-12">

                        <label class="form-label d-block">
                            Services provided *
                        </label>

                        <?php if ($services): ?>

                            <?php foreach ($services as $service): ?>

                                <div class="form-check form-check-inline">

                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="services[]"
                                        id="svc<?= (int)$service['id'] ?>"
                                        value="<?= (int)$service['id'] ?>"
                                        <?= in_array(
                                            (int)$service['id'],
                                            $oldServices,
                                            true
                                        ) ? 'checked' : '' ?>
                                    >

                                    <label
                                        class="form-check-label"
                                        for="svc<?= (int)$service['id'] ?>"
                                    >
                                        <?= e($service['service_name']) ?>
                                    </label>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="alert alert-warning">
                                No active services are currently available.
                                Please contact the administrator.
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- DESCRIPTION -->

                    <div class="col-12">

                        <label class="form-label">
                            Business description
                        </label>

                        <textarea
                            class="form-control"
                            name="description"
                            rows="3"
                            maxlength="2000"
                        ><?= pv('description') ?></textarea>

                    </div>

                    <!-- DOCUMENT -->

                    <div class="col-12">

                        <label class="form-label">
                            Business registration document
                            (PDF, JPG or PNG, max 3 MB)
                        </label>

                        <input
                            class="form-control"
                            type="file"
                            name="document"
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        >

                    </div>

                    <!-- SUBMIT -->

                    <div class="col-12">

                        <button
                            type="submit"
                            class="btn btn-warning fw-bold w-100"
                            id="submitRegistration"
                            <?= !$services ? 'disabled' : '' ?>
                        >
                            Submit registration
                        </button>

                    </div>

                </div>

            </form>

        <?php endif; ?>

    </div>

</main>

<?php if (!$success): ?>

    <!-- LEAFLET CSS -->
    <style>
        @import url("https://unpkg.com/leaflet@1.9.4/dist/leaflet.css");

        #providerLocationMap {
            background: #e9ecef;
        }

        #providerLocationMap .leaflet-container {
            font-family: inherit;
        }

        #mapLocationMessage {
            display: block;
        }
    </style>

    <!-- LEAFLET JAVASCRIPT -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');

        const useLocationButton = document.getElementById('useMyLocation');
        const clearButton = document.getElementById('clearMapLocation');

        const messageBox = document.getElementById('mapLocationMessage');
        const registrationForm = document.getElementById('providerRegistrationForm');
        const submitButton = document.getElementById('submitRegistration');

        const defaultLocation = [7.8731, 80.7718];

        // Approximate Sri Lankan geographical limits.
        // Reverse geocoding provides the country verification.
        function isInsideSriLankaBounds(lat, lng) {

            return (
                lat >= 5.85 &&
                lat <= 9.85 &&
                lng >= 79.45 &&
                lng <= 82.05
            );
        }

        function showMessage(message, type = 'info') {

            messageBox.textContent = message;

            messageBox.className = 'alert mt-2 py-2 small mb-0 alert-' + type;
        }

        // Create map centred on Sri Lanka.
        const map = L.map('providerLocationMap').setView(
            defaultLocation,
            7
        );

        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }
        ).addTo(map);

        let marker = null;
        let lastValidPosition = null;
        let lastRequestTime = 0;
        let requestNumber = 0;
        let verifiedCoordinates = null;
        let allowSubmitOnce = false;
        let checkingLocation = false;

        // Respect the public Nominatim usage limit.
        async function waitForGeocodingLimit() {

            const now = Date.now();
            const elapsed = now - lastRequestTime;
            const remaining = 1100 - elapsed;

            if (remaining > 0) {
                await new Promise(resolve => setTimeout(resolve, remaining));
            }

            lastRequestTime = Date.now();
        }

        // Verify the selected location's country.
        async function verifySriLankaLocation(lat, lng) {

            if (!isInsideSriLankaBounds(lat, lng)) {
                return false;
            }

            await waitForGeocodingLimit();

            const url = new URL(
                'https://nominatim.openstreetmap.org/reverse'
            );

            url.searchParams.set('format', 'jsonv2');
            url.searchParams.set('lat', lat);
            url.searchParams.set('lon', lng);
            url.searchParams.set('zoom', '10');
            url.searchParams.set('addressdetails', '1');

            const controller = new AbortController();

            const timeout = setTimeout(() => {
                controller.abort();
            }, 12000);

            try {

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    signal: controller.signal,
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Location verification failed.');
                }

                const data = await response.json();

                const countryCode = (
                    data.address &&
                    data.address.country_code
                ) ? data.address.country_code.toLowerCase() : '';

                return countryCode === 'lk';

            } finally {

                clearTimeout(timeout);

            }
        }

        // Add or update the map marker.
        function updateMarker(lat, lng) {

            const position = [lat, lng];

            if (!marker) {

                marker = L.marker(position, {
                    draggable: true
                }).addTo(map);

                marker.on('dragend', async function (event) {

                    const draggedPosition = event.target.getLatLng();

                    const previousPosition = lastValidPosition
                        ? [...lastValidPosition]
                        : null;

                    const success = await selectLocation(
                        draggedPosition.lat,
                        draggedPosition.lng,
                        false
                    );

                    if (!success && previousPosition) {

                        marker.setLatLng(previousPosition);

                    } else if (!success) {

                        map.removeLayer(marker);
                        marker = null;

                    }

                });

            } else {

                marker.setLatLng(position);

            }

            lastValidPosition = position;
        }

        // Validate and select a location.
        async function selectLocation(lat, lng, moveMap = true) {

            const currentRequest = ++requestNumber;

            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {

                showMessage('Please select valid coordinates.', 'danger');

                return false;
            }

            if (!isInsideSriLankaBounds(lat, lng)) {

                showMessage(
                    'Invalid location! Please select a location within Sri Lanka only.',
                    'danger'
                );

                alert('Please select a location within Sri Lanka only.');

                return false;
            }

            checkingLocation = true;

            showMessage(
                'Checking whether the selected location is in Sri Lanka...',
                'info'
            );

            try {

                const isSriLanka = await verifySriLankaLocation(lat, lng);

                // Ignore an older request if a newer selection was made.
                if (currentRequest !== requestNumber) {
                    return false;
                }

                if (!isSriLanka) {

                    showMessage(
                        'Invalid location! This location is outside Sri Lanka or could not be identified as a location in Sri Lanka.',
                        'danger'
                    );

                    alert(
                        'Invalid location!\n\nYou can only register a business location within Sri Lanka. Please select another location.'
                    );

                    return false;
                }

                latitudeInput.value = lat.toFixed(7);
                longitudeInput.value = lng.toFixed(7);

                verifiedCoordinates = lat.toFixed(7) + ',' + lng.toFixed(7);

                updateMarker(lat, lng);

                if (moveMap) {
                    map.setView([lat, lng], 15);
                }

                showMessage(
                    'Location verified successfully. Your selected business location is in Sri Lanka.',
                    'success'
                );

                return true;

            } catch (error) {

                if (currentRequest !== requestNumber) {
                    return false;
                }

                showMessage(
                    'Unable to verify this location. Please check your internet connection and try again.',
                    'danger'
                );

                alert(
                    'Unable to verify the selected location. Please check your internet connection and try again.'
                );

                return false;

            } finally {

                if (currentRequest === requestNumber) {
                    checkingLocation = false;
                }

            }
        }

        // Click map to select location.
        map.on('click', async function (event) {

            await selectLocation(
                event.latlng.lat,
                event.latlng.lng
            );

        });

        // Restore previously entered coordinates after a validation error.
        const initialLat = parseFloat(latitudeInput.value);
        const initialLng = parseFloat(longitudeInput.value);

        if (
            Number.isFinite(initialLat) &&
            Number.isFinite(initialLng)
        ) {

            selectLocation(initialLat, initialLng);

        }

        // Use device's current location.
        useLocationButton.addEventListener('click', function () {

            if (!navigator.geolocation) {

                alert('Your browser does not support location detection.');

                return;
            }

            useLocationButton.disabled = true;
            useLocationButton.textContent = 'Getting location...';

            navigator.geolocation.getCurrentPosition(

                async function (position) {

                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    const success = await selectLocation(lat, lng);

                    if (!success && lastValidPosition) {
                        map.setView(lastValidPosition, 15);
                    }

                    useLocationButton.disabled = false;
                    useLocationButton.textContent = 'Use mine';

                },

                function (error) {

                    let message = 'Unable to get your current location.';

                    if (error.code === error.PERMISSION_DENIED) {

                        message = 'Location permission was denied. Please allow location access in your browser.';

                    } else if (error.code === error.POSITION_UNAVAILABLE) {

                        message = 'Your current location is unavailable.';

                    } else if (error.code === error.TIMEOUT) {

                        message = 'Location request timed out. Please try again.';

                    }

                    alert(message);

                    useLocationButton.disabled = false;
                    useLocationButton.textContent = 'Use mine';

                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }

            );

        });

        // Clear selected location.
        clearButton.addEventListener('click', function () {

            // Invalidate any pending verification request.
            requestNumber++;

            checkingLocation = false;
            verifiedCoordinates = null;
            lastValidPosition = null;

            if (marker) {

                map.removeLayer(marker);
                marker = null;

            }

            latitudeInput.value = '';
            longitudeInput.value = '';

            showMessage(
                'Location cleared. Please select your business location on the map.',
                'info'
            );

            map.setView(defaultLocation, 7);

        });

        // Validate manually entered coordinates.
        async function updateMarkerFromInputs() {

            const lat = parseFloat(latitudeInput.value);
            const lng = parseFloat(longitudeInput.value);

            if (
                !Number.isFinite(lat) ||
                !Number.isFinite(lng)
            ) {

                verifiedCoordinates = null;

                return false;
            }

            return await selectLocation(lat, lng);
        }

        latitudeInput.addEventListener('change', updateMarkerFromInputs);
        longitudeInput.addEventListener('change', updateMarkerFromInputs);

        // Ensure the submitted coordinates have been verified.
        registrationForm.addEventListener('submit', async function (event) {

            if (allowSubmitOnce) {
                allowSubmitOnce = false;
                return;
            }

            const lat = parseFloat(latitudeInput.value);
            const lng = parseFloat(longitudeInput.value);

            if (
                !Number.isFinite(lat) ||
                !Number.isFinite(lng)
            ) {
                return; // PHP will display the required-field error.
            }

            const currentCoordinates = lat.toFixed(7) + ',' + lng.toFixed(7);

            if (
                verifiedCoordinates === currentCoordinates &&
                !checkingLocation
            ) {
                return;
            }

            event.preventDefault();

            if (checkingLocation) {

                showMessage(
                    'Please wait while the selected location is verified.',
                    'warning'
                );

                return;
            }

            submitButton.disabled = true;
            submitButton.textContent = 'Verifying location...';

            const success = await selectLocation(lat, lng, false);

            if (success) {

                allowSubmitOnce = true;

                registrationForm.requestSubmit();

            } else {

                submitButton.disabled = false;
                submitButton.textContent = 'Submit registration';

            }

        });

        // Correct map display after the page has loaded.
        setTimeout(function () {
            map.invalidateSize();
        }, 300);

    });
    </script>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
