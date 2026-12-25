
document.addEventListener('DOMContentLoaded', function () {

    const config = window.ROADRESCUE_LOCATION;

    const addressSearch = document.getElementById('addressSearch');
    const searchButton = document.getElementById('searchLocationBtn');
    const detectButton = document.getElementById('detectLocationBtn');
    const saveButton = document.getElementById('saveLocationBtn');

    const selectedAddress = document.getElementById('selectedAddress');
    const coordinates = document.getElementById('coordinates');
    const message = document.getElementById('locationMessage');

    let selectedLocation = null;
    let marker = null;

    // Initial map view: Sri Lanka
    const map = L.map('locationMap').setView(
        [7.8731, 80.7718],
        7
    );

    // OpenStreetMap tile layer
    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    // Set or move marker
    function setMarker(lat, lng) {

        if (!marker) {
            marker = L.marker([lat, lng], {
                draggable: true
            }).addTo(map);

            marker.on('dragend', function () {
                const position = marker.getLatLng();
                selectLocation(position.lat, position.lng);
            });

        } else {
            marker.setLatLng([lat, lng]);
        }
    }

    function showMessage(text, type = '') {
        message.textContent = text;
        message.className = 'location-message ' + type;
    }

    // Convert coordinates into a readable address
    async function reverseGeocode(lat, lng) {

        try {
            const url =
                'https://nominatim.openstreetmap.org/reverse' +
                '?format=jsonv2&lat=' + encodeURIComponent(lat) +
                '&lon=' + encodeURIComponent(lng);

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error('Address lookup failed.');
            }

            const data = await response.json();

            return data.display_name || 'Selected map location';

        } catch (error) {
            return 'Address unavailable. Coordinates saved instead.';
        }
    }

    // Select a location
    async function selectLocation(lat, lng) {

        selectedLocation = {
            latitude: Number(lat),
            longitude: Number(lng),
            address: ''
        };

        setMarker(lat, lng);

        selectedAddress.textContent = 'Finding address...';

        coordinates.textContent =
            'Latitude: ' + Number(lat).toFixed(6) +
            ' | Longitude: ' + Number(lng).toFixed(6);

        saveButton.disabled = true;

        const address = await reverseGeocode(lat, lng);

        selectedLocation.address = address;

        selectedAddress.textContent = address;

        saveButton.disabled = false;

        showMessage('Location selected. You can confirm it now.', 'success');
    }

    // Click map to select a location
    map.on('click', function (event) {
        selectLocation(
            event.latlng.lat,
            event.latlng.lng
        );
    });

    // Detect current location
    detectButton.addEventListener('click', function () {

        if (!navigator.geolocation) {
            showMessage(
                'Your browser does not support location detection.',
                'error'
            );
            return;
        }

        detectButton.disabled = true;
        detectButton.textContent = 'Detecting location...';

        navigator.geolocation.getCurrentPosition(

            function (position) {

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                map.setView([lat, lng], 16);

                selectLocation(lat, lng);

                detectButton.disabled = false;
                detectButton.innerHTML =
                    '<span>◎</span> Use My Current Location';
            },

            function (error) {

                let errorMessage = 'Unable to detect your location.';

                if (error.code === 1) {
                    errorMessage =
                        'Location permission was denied. Please allow location access in your browser.';
                } else if (error.code === 2) {
                    errorMessage =
                        'Your current location is unavailable.';
                } else if (error.code === 3) {
                    errorMessage =
                        'Location detection timed out. Please try again.';
                }

                showMessage(errorMessage, 'error');

                detectButton.disabled = false;
                detectButton.innerHTML =
                    '<span>◎</span> Use My Current Location';
            },

            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    });

    // Search for an address using OpenStreetMap Nominatim
    searchButton.addEventListener('click', async function () {

        const query = addressSearch.value.trim();

        if (!query) {
            showMessage('Please enter an address to search.', 'error');
            return;
        }

        searchButton.disabled = true;
        searchButton.textContent = 'Searching...';

        try {

            const url =
                'https://nominatim.openstreetmap.org/search' +
                '?format=jsonv2&limit=1&q=' +
                encodeURIComponent(query);

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error('Search request failed.');
            }

            const results = await response.json();

            if (!results.length) {
                showMessage('No matching location was found.', 'error');
                return;
            }

            const lat = Number(results[0].lat);
            const lng = Number(results[0].lon);

            map.setView([lat, lng], 16);

            await selectLocation(lat, lng);

        } catch (error) {

            showMessage(
                'Unable to search for this address. Please try again.',
                'error'
            );

        } finally {

            searchButton.disabled = false;
            searchButton.textContent = 'Search';
        }
    });

    // Save selected location to PHP session
    saveButton.addEventListener('click', async function () {

        if (!selectedLocation) {
            showMessage('Please select a location first.', 'error');
            return;
        }

        saveButton.disabled = true;
        saveButton.textContent = 'Saving location...';

        try {

            const response = await fetch(
                config.baseUrl + '/ajax/save-location.php',
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': config.csrfToken
                    },

                    body: JSON.stringify(selectedLocation)
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Unable to save location.'
                );
            }

            showMessage(
                'Your location has been saved successfully.',
                'success'
            );

            saveButton.textContent = 'Location Confirmed';

        } catch (error) {

            showMessage(error.message, 'error');

            saveButton.disabled = false;
            saveButton.textContent = 'Confirm This Location';
        }
    });

    // Restore a previously saved location
    if (config.savedLocation &&
        config.savedLocation.latitude &&
        config.savedLocation.longitude) {

        const lat = Number(config.savedLocation.latitude);
        const lng = Number(config.savedLocation.longitude);

        map.setView([lat, lng], 15);

        selectedLocation = {
            latitude: lat,
            longitude: lng,
            address: config.savedLocation.address || ''
        };

        setMarker(lat, lng);

        selectedAddress.textContent =
            selectedLocation.address || 'Previously selected location';

        coordinates.textContent =
            'Latitude: ' + lat.toFixed(6) +
            ' | Longitude: ' + lng.toFixed(6);

        saveButton.disabled = false;
        saveButton.textContent = 'Update Confirmed Location';
    }

});
