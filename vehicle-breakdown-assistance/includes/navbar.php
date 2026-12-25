
<?php

require_once __DIR__ . '/auth.php';

?>

<nav class="navbar navbar-expand-lg navbar-dark main-navbar sticky-top">

    <div class="container">

        <a class="navbar-brand brand-logo d-flex align-items-center gap-2"
        href="<?= BASE_URL ?>/">

            <img
                src="<?= BASE_URL ?>/assets/images/RoadRescue.png"
                alt="RoadRescue Logo"
                style="height: 52px; width: auto; max-width: 210px; object-fit: contain;"
            >

            <span class="fw-bold" style="font-size: 22px; color: #ffffff;">
                RoadRescue
            </span>

        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavigation"
            aria-controls="mainNavigation"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNavigation">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/#home">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/find-providers.php">
                        Find Assistance
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/location.php" class="nav-link">
                        Select Location
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/booking-status.php" class="nav-link">
                        Track Booking
                    </a>
                </li>

            </ul>

            <div class="navbar-actions ms-lg-3">

                <?php if (customer_logged_in()): ?>

                    <a href="<?= BASE_URL ?>/my-account.php"
                       class="btn btn-warning btn-sm">

                        <i class="bi bi-person-circle me-1"></i>

                        My Account

                    </a>

                <?php else: ?>

                    <a href="<?= BASE_URL ?>/login.php"
                       class="login-link">

                        Login

                    </a>

                    <a href="<?= BASE_URL ?>/register.php"
                       class="btn btn-warning btn-sm">

                        Register

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>
