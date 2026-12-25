
<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (customer_logged_in()) {
    header('Location: ' . BASE_URL . '/my-account.php');
    exit;
}

$pageTitle = 'Customer Login';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">

<section class="auth-section">

    <div class="container">

        <div class="auth-wrapper">

            <div class="auth-info">


                <span class="auth-eyebrow">WELCOME BACK</span>

                <h1>Your Roadside Assistance, All in One Place.</h1>

                <p>
                    Sign in to manage your assistance requests,
                    monitor booking progress and access your
                    customer account.
                </p>

                <div class="auth-benefits">

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        View your booking history
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Check booking status
                    </div>

                    <div>
                        <i class="bi bi-check-circle-fill"></i>
                        Submit service reviews
                    </div>

                </div>

            </div>

            <div class="auth-form-container">

                <div class="auth-form-heading">

                    <h2>Customer Login</h2>

                    <p>Enter your account credentials below.</p>

                </div>

                <div id="authMessage"></div>

                <form id="loginForm">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(customer_csrf_token()) ?>"
                    >

                    <div class="mb-4">

                        <label class="form-label">
                            Email Address or Mobile Number
                        </label>

                        <input
                            type="text"
                            name="login_identifier"
                            class="form-control"
                            placeholder="Email or mobile number"
                            maxlength="150"
                            required
                        >

                    </div>

                    <div class="mb-4">

                        <label class="form-label">Password</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="Enter your password"
                            required
                        >

                    </div>

                    <button
                        type="submit"
                        id="loginButton"
                        class="btn btn-warning w-100 auth-submit"
                    >

                        Sign In

                        <i class="bi bi-arrow-right ms-2"></i>

                    </button>

                </form>

                <div class="auth-switch">

                    Don't have an account?

                    <a href="<?= BASE_URL ?>/register.php">
                        Create Account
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
