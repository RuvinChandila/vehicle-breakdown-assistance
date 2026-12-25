
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Find Vehicle Breakdown Assistance';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// ==================================================
// LOAD AVAILABLE SERVICES FROM DATABASE
// ==================================================

$stmt = $pdo->query("
    SELECT id, service_name, description
    FROM services
    WHERE status = 'active'
    ORDER BY service_name ASC
");

$services = $stmt->fetchAll();

// ==================================================
// LOAD RECENT PUBLISHED CUSTOMER REVIEWS
// ==================================================

$stmt = $pdo->query("
    SELECT
        r.id,
        r.customer_name,
        r.rating,
        r.review_text,
        r.created_at,
        COALESCE(sp.business_name, 'RoadRescue Service Provider') AS business_name
    FROM reviews r
    LEFT JOIN service_providers sp
        ON r.provider_id = sp.id
    WHERE r.review_status = 'published'
    ORDER BY r.created_at DESC, r.id DESC
    LIMIT 6
");

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- ==================================================
     HERO SECTION
================================================== -->

<section class="hero-section">

    <!-- HERO BACKGROUND IMAGE SLIDESHOW -->
    <div id="heroBackgroundCarousel"
         class="carousel slide carousel-fade hero-background-carousel"
         data-bs-ride="carousel"
         data-bs-interval="5000"
         data-bs-pause="false">

        <div class="carousel-inner">

            <div class="carousel-item active">
                <img
                    src="https://images.unsplash.com/photo-1489824904134-891ab64532f1?auto=format&fit=crop&w=2000&q=85"
                    class="d-block w-100"
                    alt="Car travelling on a road">
            </div>

        </div>

    </div>

    <div class="hero-overlay"></div>

    <div class="container position-relative">

        <div class="row align-items-center min-vh-75">

            <div class="col-lg-7 py-5">

                <h1 class="hero-title">

                    Vehicle Trouble?

                    <span>Help Is Just Around The Corner.</span>

                </h1>

                <p class="hero-description">

                    Find nearby vehicle repair professionals,
                    towing services and emergency roadside
                    assistance wherever you are in Sri Lanka.

                </p>

                <div class="hero-buttons">

                    <a href="<?= BASE_URL ?>/find-providers.php"
                       class="btn btn-warning btn-lg hero-primary-btn">

                        <i class="bi bi-geo-alt-fill me-2"></i>

                        Find Nearby Assistance

                    </a>

                    <a href="#how-it-works"
                       class="btn btn-outline-light btn-lg hero-secondary-btn">

                        How It Works

                        <i class="bi bi-arrow-right ms-2"></i>

                    </a>

                </div>

                <div class="hero-features mt-5">

                    <div>
                        <i class="bi bi-geo-alt-fill"></i>
                        Location Based Search
                    </div>

                    <div>
                        <i class="bi bi-star-fill"></i>
                        Customer Ratings
                    </div>

                    <div>
                        <i class="bi bi-telephone-fill"></i>
                        Direct Calling
                    </div>

                </div>

            </div>

            <div class="col-lg-5 d-none d-lg-block">

                <div class="hero-info-card">

                    <div class="hero-info-icon">
                        <i class="bi bi-car-front-fill"></i>
                    </div>

                    <h4>Need Emergency Help?</h4>

                    <p>
                        Find available assistance providers
                        around your current location.
                    </p>

                    <a href="<?= BASE_URL ?>/find-providers.php"
                       class="btn btn-warning w-100">

                        Find Assistance

                        <i class="bi bi-arrow-right ms-2"></i>

                    </a>

                    <div class="hero-card-bottom">

                        <i class="bi bi-check-circle-fill"></i>

                        No account required to search

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- ==================================================
     QUICK FEATURES
================================================== -->

<section class="quick-features-section">

    <div class="container">

        <div class="row g-3">

            <div class="col-md-4">

                <div class="quick-feature">

                    <div class="quick-feature-icon">
                        <i class="bi bi-geo-alt"></i>
                    </div>

                    <div>
                        <h6>Find Nearby Providers</h6>
                        <p>Discover assistance around your location.</p>
                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="quick-feature">

                    <div class="quick-feature-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>

                    <div>
                        <h6>Verified Providers</h6>
                        <p>Find approved registered businesses.</p>
                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="quick-feature">

                    <div class="quick-feature-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>

                    <div>
                        <h6>Easy Online Booking</h6>
                        <p>Request roadside assistance online.</p>
                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- ==================================================
     ABOUT SECTION
================================================== -->

<section class="section-padding" id="about">

    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <div class="about-image-wrapper">

                    <!-- ABOUT IMAGE SLIDESHOW -->
                    <div id="aboutImageCarousel"
                         class="carousel slide carousel-fade about-image-carousel"
                         data-bs-ride="carousel"
                         data-bs-interval="4500">

                        <div class="carousel-inner">

                            <div class="carousel-item active">
                                <img
                                    src="https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=1000&q=85"
                                    class="d-block w-100 about-image"
                                    alt="Automotive engine repair">
                            </div>

                            <div class="carousel-item">
                                <img
                                    src="https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=1000&q=85"
                                    class="d-block w-100 about-image"
                                    alt="Vehicle maintenance and inspection">
                            </div>

                            <div class="carousel-item">
                                <img
                                    src="https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?auto=format&fit=crop&w=1000&q=85"
                                    class="d-block w-100 about-image"
                                    alt="Automotive workshop and repair">
                            </div>

                        </div>

                        <button class="carousel-control-prev" type="button"
                                data-bs-target="#aboutImageCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>

                        <button class="carousel-control-next" type="button"
                                data-bs-target="#aboutImageCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>

                    </div>

                    <div class="about-experience-card">

                        <i class="bi bi-tools"></i>

                        <div>
                            <strong>Roadside Support</strong>
                            <span>When you need it most</span>
                        </div>

                    </div>

                </div>

            </div>

            <div class="col-lg-6">

                <h2 class="section-title">

                    Making Vehicle Breakdown Assistance Easier.

                </h2>

                <p class="section-description">

                    Vehicle breakdowns can happen unexpectedly.
                    Finding the right mechanic or roadside
                    assistance provider can be difficult,
                    especially in an unfamiliar location.

                </p>

                <p class="section-description">

                    RoadRescue connects vehicle owners with
                    registered vehicle assistance businesses.
                    Our platform helps customers discover
                    nearby providers, compare ratings,
                    view services and request assistance.

                </p>

                <div class="about-points">

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Location-based service discovery
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Compare distance and customer reviews
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Direct contact and online booking
                    </div>

                </div>

                <a href="<?= BASE_URL ?>/find-providers.php"
                   class="btn btn-dark-blue mt-4">

                    Explore Assistance

                    <i class="bi bi-arrow-right ms-2"></i>

                </a>

            </div>

        </div>

    </div>

</section>

<!-- ==================================================
     SERVICES SECTION
================================================== -->

<section class="section-padding bg-light-section" id="services">

    <div class="container">

        <div class="section-heading text-center">

            <h2 class="section-title">
                Roadside Assistance Services
            </h2>

            <p class="section-description">

                Find the right assistance for your vehicle
                from our registered service providers.

            </p>

        </div>

        <div class="row g-4 mt-3">

            <?php

            $serviceIcons = [
                'towing' => 'bi-truck',
                'battery' => 'bi-battery-charging',
                'tyre' => 'bi-circle',
                'fuel' => 'bi-fuel-pump',
                'engine' => 'bi-gear',
                'electrical' => 'bi-lightning-charge',
                'lockout' => 'bi-key',
                'accident' => 'bi-car-front',
                'mechanical' => 'bi-tools',
                'emergency' => 'bi-exclamation-triangle'
            ];

            foreach ($services as $service):

                $serviceName = strtolower($service['service_name']);

                $serviceIcon = 'bi-wrench-adjustable';

                foreach ($serviceIcons as $keyword => $icon) {

                    if (strpos($serviceName, $keyword) !== false) {

                        $serviceIcon = $icon;

                        break;
                    }
                }

            ?>

                <div class="col-sm-6 col-lg-4">

                    <div class="service-card h-100">

                        <div class="service-icon">

                            <i class="bi <?= e($serviceIcon) ?>"></i>

                        </div>

                        <h5><?= e($service['service_name']) ?></h5>

                        <p>

                            <?= e(
                                $service['description']
                                ?: 'Find nearby professionals offering this service.'
                            ) ?>

                        </p>

                        <a href="<?= BASE_URL ?>/find-providers.php?service=<?= (int)$service['id'] ?>"
                           class="service-link">

                            Find Providers

                            <i class="bi bi-arrow-right"></i>

                        </a>

                    </div>

                </div>

            <?php endforeach; ?>

            <?php if (empty($services)): ?>

                <div class="col-12 text-center">

                    <p>No services are currently available.</p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- ==================================================
     HOW IT WORKS
================================================== -->

<section class="section-padding" id="how-it-works">

    <div class="container">

        <div class="section-heading text-center">

            <h2 class="section-title">
                How RoadRescue Works
            </h2>

            <p class="section-description">

                Get connected with roadside assistance
                in just a few simple steps.

            </p>

        </div>

        <div class="row g-4 mt-4">

            <div class="col-md-4">

                <div class="process-card">

                    <div class="process-number">01</div>

                    <div class="process-icon">
                        <i class="bi bi-geo-alt"></i>
                    </div>

                    <h5>Share Your Location</h5>

                    <p>
                        Allow location access or manually
                        select your vehicle breakdown location.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="process-card">

                    <div class="process-number">02</div>

                    <div class="process-icon">
                        <i class="bi bi-search"></i>
                    </div>

                    <h5>Find Nearby Providers</h5>

                    <p>
                        Compare registered service providers
                        based on distance, services and ratings.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="process-card">

                    <div class="process-number">03</div>

                    <div class="process-icon">
                        <i class="bi bi-telephone"></i>
                    </div>

                    <h5>Call or Book Assistance</h5>

                    <p>
                        Contact your preferred provider
                        or submit an online assistance request.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- ==================================================
     EMERGENCY CALL TO ACTION
================================================== -->

<section class="emergency-section">

    <div class="container">

        <div class="row align-items-center g-4">

            <div class="col-lg-8">

                <span class="emergency-label">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    NEED ASSISTANCE?
                </span>

                <h2>Don't Let a Breakdown Ruin Your Journey.</h2>

                <p>
                    Find nearby assistance providers and
                    get connected with the right professionals.
                </p>

            </div>

            <div class="col-lg-4 text-lg-end">

                <a href="<?= BASE_URL ?>/find-providers.php"
                   class="btn btn-warning btn-lg">

                    Find Help Now

                    <i class="bi bi-arrow-right ms-2"></i>

                </a>

            </div>

        </div>

    </div>

</section>

<!-- ==================================================
     CUSTOMER REVIEWS
================================================== -->

<section class="section-padding bg-light-section" id="reviews">

    <div class="container">

        <div class="section-heading text-center">

            <h2 class="section-title">
                What Customers Say
            </h2>

            <p class="section-description">
                Real feedback from customers who have used RoadRescue.
            </p>

        </div>

        <div class="row g-4 mt-3">

            <?php if (!empty($reviews)): ?>

                <?php foreach ($reviews as $review): ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="review-card h-100">

                            <div class="review-stars">

                                <?php for ($i = 1; $i <= 5; $i++): ?>

                                    <i class="bi <?= $i <= (int)$review['rating']
                                        ? 'bi-star-fill'
                                        : 'bi-star' ?>"></i>

                                <?php endfor; ?>

                            </div>

                            <p class="review-text">

                                <?php if (!empty($review['review_text'])): ?>

                                    "<?= e($review['review_text']) ?>"

                                <?php else: ?>

                                    Customer rated this service <?= (int)$review['rating'] ?> out of 5 stars.

                                <?php endif; ?>

                            </p>

                            <div class="review-author">

                                <div class="review-avatar">

                                    <?= e(strtoupper(
                                        mb_substr($review['customer_name'], 0, 1)
                                    )) ?>

                                </div>

                                <div>

                                    <strong>
                                        <?= e($review['customer_name']) ?>
                                    </strong>

                                    <small>
                                        <?= e($review['business_name']) ?>
                                    </small>

                                    <small>
                                        <?= !empty($review['created_at'])
                                            ? e(date('d M Y', strtotime($review['created_at'])))
                                            : '' ?>
                                    </small>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12 text-center">

                    <div class="empty-reviews">

                        <i class="bi bi-chat-square-text"></i>

                        <h5>No Published Reviews Yet</h5>

                        <p>
                            Customer reviews will appear here
                            once they have been published by the administrator.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- ==================================================
     SERVICE PROVIDER REGISTRATION SECTION
================================================== -->

<section class="provider-registration-section">

    <div class="container">

        <div class="row align-items-center g-4">

            <div class="col-lg-8">

   
                <h2>
                    Own a Vehicle Assistance Business?
                    <span>Join RoadRescue Today!</span>
                </h2>

                <p>
                    Connect your business with customers looking for
                    vehicle breakdown assistance across Sri Lanka.
                    Register your business, showcase your services
                    and help more vehicle owners find the assistance
                    they need.
                </p>

                <div class="provider-registration-section-benefits">

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Reach more potential customers
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Showcase your business and services
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Receive online assistance requests
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Build trust through customer reviews
                    </div>

                </div>

            </div>

            <div class="col-lg-4">

                <div class="provider-registration-section-card">

                    <h4>Grow Your Business With RoadRescue</h4>

                    <p>
                        Become a registered service provider
                        and connect with customers who need your services.
                    </p>

                    <a href="<?= BASE_URL ?>/register-provider.php"
                       class="btn btn-warning btn-lg w-100 fw-bold">

                        Register Your Business

                        <i class="bi bi-arrow-right ms-2"></i>

                    </a>

                    <small>
                        <i class="bi bi-shield-check me-1"></i>
                        All registrations are subject to administrator approval.
                    </small>

                </div>

            </div>

        </div>

    </div>

</section>



<!-- ==================================================
     CONTACT SECTION
================================================== -->

<section class="section-padding" id="contact">

    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <h2 class="section-title">
                    Need Vehicle Assistance?
                </h2>

                <p class="section-description">

                    Our platform helps you discover nearby
                    registered vehicle assistance providers.
                    Start searching now.

                </p>

                <div class="contact-feature">

                    <i class="bi bi-geo-alt-fill"></i>

                    <div>
                        <strong>Find Nearby Assistance</strong>
                        <p>Search based on your current location.</p>
                    </div>

                </div>

                <div class="contact-feature">

                    <i class="bi bi-telephone-fill"></i>

                    <div>
                        <strong>Direct Contact</strong>
                        <p>Call providers directly from your device.</p>
                    </div>

                </div>

                <div class="contact-feature">

                    <i class="bi bi-calendar-check-fill"></i>

                    <div>
                        <strong>Online Booking</strong>
                        <p>Submit your assistance request online.</p>
                    </div>

                </div>

            </div>

            <div class="col-lg-6">

                <div class="contact-card">

                    <h3>Find Help Near You</h3>

                    <p>
                        Start searching for vehicle breakdown
                        assistance providers in your area.
                    </p>

                    <a href="<?= BASE_URL ?>/find-providers.php"
                       class="btn btn-warning btn-lg w-100">

                        <i class="bi bi-geo-alt-fill me-2"></i>

                        Find Nearby Providers

                    </a>

                    <div class="contact-note">

                        <i class="bi bi-info-circle"></i>

                        You can search without creating an account.

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
