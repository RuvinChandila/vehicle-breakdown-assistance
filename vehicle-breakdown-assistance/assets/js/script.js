
/* =====================================================
   ROADRESCUE - MAIN JAVASCRIPT
===================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // ==============================================
    // CLOSE MOBILE NAVBAR AFTER CLICKING A LINK
    // ==============================================

    const navbarLinks = document.querySelectorAll(
        '.main-navbar .nav-link'
    );

    const navbarCollapse = document.getElementById(
        'mainNavigation'
    );

    navbarLinks.forEach(function (link) {

        link.addEventListener('click', function () {

            if (
                navbarCollapse &&
                window.innerWidth < 992 &&
                navbarCollapse.classList.contains('show')
            ) {

                const instance = bootstrap.Collapse.getOrCreateInstance(
                    navbarCollapse
                );

                instance.hide();
            }

        });

    });

    // ==============================================
    // SMOOTH SCROLL FOR INTERNAL LINKS
    // ==============================================

    document.querySelectorAll('a[href^="#"]').forEach(function (link) {

        link.addEventListener('click', function (event) {

            const targetId = this.getAttribute('href');

            if (!targetId || targetId === '#') {
                return;
            }

            const target = document.querySelector(targetId);

            if (target) {

                event.preventDefault();

                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

            }

        });

    });

    // ==============================================
    // ADD SHADOW TO NAVBAR WHEN SCROLLING
    // ==============================================

    const navbar = document.querySelector('.main-navbar');

    if (navbar) {

        window.addEventListener('scroll', function () {

            if (window.scrollY > 30) {

                navbar.style.boxShadow =
                    '0 5px 20px rgba(0,0,0,0.18)';

            } else {

                navbar.style.boxShadow =
                    '0 3px 15px rgba(0,0,0,0.08)';

            }

        });

    }

});

// ==================================================
// REUSABLE AJAX REQUEST FUNCTION
// ==================================================

async function ajaxRequest(url, options = {}) {

    const defaultOptions = {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
    };

    const settings = {
        ...defaultOptions,
        ...options,
        headers: {
            ...defaultOptions.headers,
            ...(options.headers || {})
        }
    };

    try {

        const response = await fetch(url, settings);

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || 'An unexpected error occurred.'
            );

        }

        return result;

    } catch (error) {

        console.error('AJAX Error:', error);

        throw error;

    }

}

// ==================================================
// FORMAT DISTANCE
// ==================================================

function formatDistance(distance) {

    const km = Number(distance);

    if (!Number.isFinite(km)) {
        return 'Distance unavailable';
    }

    return km.toFixed(1) + ' km';

}

// ==================================================
// DISPLAY NOTIFICATION
// ==================================================

function showNotification(message, type = 'success') {

    const container = document.getElementById(
        'notificationContainer'
    );

    if (!container) {
        alert(message);
        return;
    }

    const alertElement = document.createElement('div');

    const allowedTypes = [
        'success',
        'danger',
        'warning',
        'info'
    ];

    if (!allowedTypes.includes(type)) {
        type = 'info';
    }

    alertElement.className =
        'alert alert-' + type + ' shadow-sm';

    alertElement.textContent = message;

    container.appendChild(alertElement);

    setTimeout(function () {

        alertElement.remove();

    }, 4000);

}
