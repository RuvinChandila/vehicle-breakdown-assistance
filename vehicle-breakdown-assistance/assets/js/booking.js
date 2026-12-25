
document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById('bookingMap');

    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    const latitudeInput = document.getElementById('breakdown_latitude');
    const longitudeInput = document.getElementById('breakdown_longitude');
    const addressInput = document.getElementById('breakdown_address');
    const status = document.getElementById('locationStatus');

    const map = L.map('bookingMap').setView([7.8731, 80.7718], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    let marker = null;

    function setLocation(lat, lng) {

        latitudeInput.value = lat.toFixed(7);
        longitudeInput.value = lng.toFixed(7);

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
        }

        status.textContent =
            'Selected coordinates: ' + lat.toFixed(5) + ', ' + lng.toFixed(5);

        map.setView([lat, lng], 16);
    }

    // Restore previously selected coordinates.
    if (latitudeInput.value && longitudeInput.value) {
        const lat = Number(latitudeInput.value);
        const lng = Number(longitudeInput.value);

        if (
            Number.isFinite(lat) &&
            Number.isFinite(lng) &&
            lat >= -90 && lat <= 90 &&
            lng >= -180 && lng <= 180
        ) {
            setLocation(lat, lng);
        }
    }

    // Select a location by clicking the map.
    map.on('click', function (event) {

        const lat = event.latlng.lat;
        const lng = event.latlng.lng;

        setLocation(lat, lng);

        status.textContent =
            'Location selected. Please enter or confirm the address above.';
    });

    // Current location button.
    document.getElementById('useCurrentLocation')
        .addEventListener('click', function () {

            if (!navigator.geolocation) {
                status.textContent = 'Geolocation is not supported by this browser.';
                return;
            }

            status.textContent = 'Getting your current location...';

            navigator.geolocation.getCurrentPosition(

                function (position) {

                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    setLocation(lat, lng);

                    status.textContent =
                        'Your current location has been selected. Please confirm the address.';

                },

                function (error) {

                    const messages = {
                        1: 'Location permission was denied.',
                        2: 'Your location is currently unavailable.',
                        3: 'Location request timed out.'
                    };

                    status.textContent =
                        messages[error.code] || 'Unable to get your location.';
                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        });

    // Clear selected coordinates.
    document.getElementById('clearLocation')
        .addEventListener('click', function () {

            latitudeInput.value = '';
            longitudeInput.value = '';

            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }

            status.textContent = 'No map location selected.';
            map.setView([7.8731, 80.7718], 7);
        });

});
