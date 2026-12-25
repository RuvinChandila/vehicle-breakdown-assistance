
<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (customer_logged_in()) {
    header('Location: ' . BASE_URL . '/my-account.php');
    exit;
}

$pageTitle = 'Create Customer Account';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">

<section class="auth-section">

    <div class="container">

        <div class="auth-wrapper">

            <div class="auth-info">

                <span class="auth-eyebrow">JOIN ROADRESCUE</span>

                <h1>Get Back on the Road with Confidence.</h1>

                <p>
                    Create your account to manage bookings,
                    track assistance requests and review
                    your service providers.
                </p>

                <div class="auth-benefits">

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Manage your bookings
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Track booking status
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Review completed services
                    </div>

                </div>

            </div>

            <div class="auth-form-container">

                <div class="auth-form-heading">

                    <h2>Create Account</h2>

                    <p>Enter your details to get started.</p>

                </div>

                <div id="authMessage"></div>

                <form id="registerForm">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(customer_csrf_token()) ?>"
                    >

                    <div class="mb-3">

                        <label class="form-label">Full Name *</label>

                        <input
                            type="text"
                            name="full_name"
                            class="form-control"
                            placeholder="Enter your full name"
                            maxlength="100"
                            required
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Mobile Number *</label>

                        <input
                            type="tel"
                            name="mobile_number"
                            class="form-control"
                            placeholder="07XXXXXXXX"
                            maxlength="20"
                            required
                        >

                        <small class="text-muted">
                            Enter your Sri Lankan mobile number.
                        </small>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Email Address *</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="example@email.com"
                            maxlength="150"
                            required
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Password *</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="Minimum 8 characters"
                            minlength="8"
                            required
                        >

                    </div>

                    <div class="mb-4">

                        <label class="form-label">
                            Confirm Password *
                        </label>

                        <input
                            type="password"
                            name="confirm_password"
                            class="form-control"
                            placeholder="Re-enter your password"
                            minlength="8"
                            required
                        >

                    </div>

                    <button
                        type="submit"
                        class="btn btn-warning w-100 auth-submit"
                        id="registerButton"
                    >

                        Create My Account

                        <i class="bi bi-arrow-right ms-2"></i>

                    </button>

                </form>

                <div class="auth-switch">

                    Already have an account?

                    <a href="<?= BASE_URL ?>/login.php">
                        Sign In
                    </a>

                </div>

                <div class="auth-guest">

                    <a href="<?= BASE_URL ?>/find-providers.php">

                        <i class="bi bi-geo-alt"></i>

                        Continue without an account

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<script>
window.ROADRESCUE = {
    baseUrl: <?= json_encode(BASE_URL) ?>,
    csrfToken: <?= json_encode(customer_csrf_token()) ?>
};
</script>

<script src="<?= BASE_URL ?>/assets/js/auth.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
