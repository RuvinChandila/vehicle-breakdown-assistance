
document.addEventListener('DOMContentLoaded', function () {

    const config = window.ROADRESCUE_SEARCH;

    const serviceFilter = document.getElementById('serviceFilter');
    const radiusFilter = document.getElementById('radiusFilter');
    const sortFilter = document.getElementById('sortFilter');
    const ratingFilter = document.getElementById('ratingFilter');
    const searchButton = document.getElementById('searchProvidersBtn');

    const resultsContainer = document.getElementById('providerResults');
    const resultsCount = document.getElementById('resultsCount');
    const resultsDescription = document.getElementById('resultsDescription');

    // Initialise map
    const map = L.map('providerMap').setView(
        [config.latitude, config.longitude],
        13
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    const providerLayer = L.layerGroup().addTo(map);

    // Customer marker
    const customerIcon = L.divIcon({
        className: 'customer-map-marker',
        html: '<div class="customer-marker-inner"><i class="bi bi-person-fill"></i></div>',
        iconSize: [38, 38],
        iconAnchor: [19, 19]
    });

    L.marker(
        [config.latitude, config.longitude],
        { icon: customerIcon }
    )
    .addTo(map)
    .bindPopup('Your selected location');

    // Create provider marker
    const providerIcon = L.divIcon({
        className: 'provider-map-marker',
        html: '<div class="provider-marker-inner"><i class="bi bi-tools"></i></div>',
        iconSize: [36, 36],
        iconAnchor: [18, 18]
    });

    function createElement(tag, className, content) {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (content !== undefined) {
            element.textContent = content;
        }

        return element;
    }

    function displayLoading() {

        resultsContainer.replaceChildren();

        const loading = createElement('div', 'provider-loading');

        const spinner = createElement('div', 'spinner-border text-danger');

        const text = createElement(
            'p',
            '',
            'Finding nearby service providers...'
        );

        loading.append(spinner, text);

        resultsContainer.appendChild(loading);
    }

    function displayEmpty(message) {

        resultsContainer.replaceChildren();

        const empty = createElement('div', 'provider-empty');

        const icon = createElement('div', 'empty-icon', '⌖');

        const heading = createElement(
            'h6',
            '',
            'No providers found'
        );

        const description = createElement(
            'p',
            '',
            message
        );

        empty.append(icon, heading, description);

        resultsContainer.appendChild(empty);
    }

    
    function createProviderCard(provider) {

        const card = createElement('article', 'provider-card');

        const top = createElement('div', 'provider-card-top');

        const icon = createElement(
            'div',
            'provider-business-icon',
            '🔧'
        );

        const business = createElement('div', 'provider-business-info');

        const name = createElement(
            'h6',
            'provider-business-name',
            provider.business_name
        );

        const city = createElement(
            'p',
            'provider-business-location',
            [provider.city, provider.district].filter(Boolean).join(', ')
                || provider.address
        );

        business.append(name, city);

        const distance = createElement(
            'span',
            'provider-distance',
            provider.distance_km.toFixed(2) + ' km'
        );

        top.append(icon, business, distance);

        const rating = createElement(
            'div',
            'provider-rating',
            provider.review_count > 0
                ? '★ ' + provider.avg_rating.toFixed(1) +
                  ' (' + provider.review_count + ' review' +
                  (provider.review_count === 1 ? '' : 's') + ')'
                : 'No reviews yet'
        );

        const services = createElement(
            'div',
            'provider-service-list',
            provider.services
        );

        const address = createElement('p', 'provider-card-address');

        const addressIcon = createElement('i', 'bi bi-geo-alt');

        address.append(
            addressIcon,
            document.createTextNode(' ' + provider.address)
        );

        const actions = createElement('div', 'provider-card-actions');

        const callButton = createElement(
            'a',
            'provider-call-btn',
            'Call Provider'
        );

        callButton.href = 'tel:' + provider.contact_number;

        const detailsButton = createElement(
            'a',
            'provider-details-btn',
            'View Details'
        );

        detailsButton.href =
            config.baseUrl + '/provider-details.php?id=' +
            encodeURIComponent(provider.id);

        const mapButton = createElement(
            'button',
            'provider-map-btn',
            'View on Map'
        );

        mapButton.type = 'button';

        mapButton.addEventListener('click', function () {

            map.setView(
                [provider.latitude, provider.longitude],
                16
            );

            const marker = providerLayer.getLayers().find(function (item) {
                return item.options.providerId === provider.id;
            });

            if (marker) {
                marker.openPopup();
            }

        });

        actions.append(callButton, detailsButton, mapButton);

        card.append(top, rating, services, address, actions);

        return card;
    }


    function addProviderMarker(provider) {

        const marker = L.marker(
            [provider.latitude, provider.longitude],
            { icon: providerIcon }
        );

        marker.options.providerId = provider.id;

        const popup = document.createElement('div');
        popup.className = 'provider-popup';

        const name = createElement(
            'strong',
            '',
            provider.business_name
        );

        const distance = createElement(
            'p',
            '',
            provider.distance_km.toFixed(2) + ' km away'
        );

        const phone = createElement(
            'p',
            '',
            provider.contact_number
        );

        const call = createElement(
            'a',
            '',
            'Call provider'
        );

        call.href = 'tel:' + provider.contact_number;

        const popupRating = createElement(
            'p',
            '',
            provider.review_count > 0
                ? '★ ' + provider.avg_rating.toFixed(1) + ' (' + provider.review_count + ')'
                : 'No reviews yet'
        );

        popup.append(name, popupRating, distance, phone, call);

        marker.bindPopup(popup);

        providerLayer.addLayer(marker);
    }

    async function searchProviders() {

        displayLoading();

        searchButton.disabled = true;
        searchButton.textContent = 'Searching...';

        providerLayer.clearLayers();

        const serviceId = serviceFilter.value;
        const radius = radiusFilter.value;

        const params = new URLSearchParams({
            radius: radius,
            sort: sortFilter.value,
            min_rating: ratingFilter.value
        });

        if (serviceId) {
            params.set('service_id', serviceId);
        }

        try {

            const response = await fetch(
                config.baseUrl +
                '/ajax/search-providers.php?' +
                params.toString()
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Unable to search providers.'
                );
            }

            const providers = result.providers || [];

            resultsContainer.replaceChildren();

            resultsCount.textContent = providers.length;

            resultsDescription.textContent =
                'Providers within ' + radius + ' km of your location';

            if (providers.length === 0) {

                displayEmpty(
                    'Try increasing your search distance or selecting another service category.'
                );

                return;
            }

            const bounds = L.latLngBounds([
                [config.latitude, config.longitude]
            ]);

            providers.forEach(function (provider) {

                const card = createProviderCard(provider);

                resultsContainer.appendChild(card);

                addProviderMarker(provider);

                bounds.extend([
                    provider.latitude,
                    provider.longitude
                ]);

            });

            map.fitBounds(bounds, {
                padding: [40, 40],
                maxZoom: 15
            });

        } catch (error) {

            displayEmpty(error.message);

            resultsCount.textContent = '0';

            resultsDescription.textContent =
                'Unable to load provider results';

        } finally {

            searchButton.disabled = false;
            searchButton.innerHTML =
                '<i class="bi bi-search"></i> Search Providers';
        }
    }

    searchButton.addEventListener('click', searchProviders);

    // Re-run the search immediately when a filter changes (AJAX, no reload).
    [serviceFilter, radiusFilter, sortFilter, ratingFilter].forEach(function (el) {
        el.addEventListener('change', searchProviders);
    });

    const presetService = new URLSearchParams(window.location.search).get('service');
    if (presetService) {
        serviceFilter.value = presetService;
    }

    // Automatically load providers when the page opens
    searchProviders();

});
