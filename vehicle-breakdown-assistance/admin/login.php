
<?php
require_once __DIR__ . '/includes/admin-auth.php';

if (admin_is_logged_in()) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf)) {
        $error = 'Your session has expired. Please refresh the page.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } elseif (login_blocked($pdo, 'admin', $identifier)) {
        $error = 'Too many failed attempts. Please try again in 15 minutes.';
    } else {
        $stmt = $pdo->prepare("
            SELECT id, username, email, password, status
            FROM admins
            WHERE username = ? OR email = ?
            LIMIT 1
        ");

        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $admin &&
            $admin['status'] === 'active' &&
            password_verify($password, $admin['password'])
        ) {
            login_cleared($pdo, 'admin', $identifier);
            session_regenerate_id(true);

            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_last_activity'] = time();

            header('Location: ' . BASE_URL . '/admin/index.php');
            exit;
        }

        login_failed($pdo, 'admin', $identifier);
        $error = 'Invalid login details or your account is inactive.';
    }
}

$message = $_GET['message'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Login | RoadRescue</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            background: #10243E;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: #F5F7FA;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 15px 50px rgba(20, 32, 55, .08);
        }

        /* Brand */

        .brand {
            text-align: center;
            margin-bottom: 27px;
        }

        .brand-logo {
            width: 100%;
            max-width: 230px;
            height: 90px;

            object-fit: contain;

            margin: 0 auto 10px;
            display: block;
        }

        .brand h1 {
            color: var(--dark-navy);
            font-size: 25px;
            font-weight: 850;
            margin-bottom: 7px;
        }

        .brand p {
            color: var(--muted-color);
            font-size: 13px;
            margin: 0;
        }

        .admin-label {
            display: inline-block;
            color: #FF9F1C;
            background: #fff0f0;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 17px;
        }

        .form-label {
            color: #344054;
            font-size: 13px;
            font-weight: 700;
        }

        .form-control {
            padding: 13px 14px;
            border: 1px solid #dfe4ec;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #FF9F1C;
            box-shadow: 0 0 0 3px rgba(230, 57, 70, .09);
        }

        .login-btn {
            width: 100%;
            border: 0;
            background: #FF9F1C;
            color: #10243E;
            padding: 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 800;
            margin-top: 10px;
        }

        .login-btn:hover {
            background: #e99826;
        }

        .login-footer {
            text-align: center;
            margin-top: 25px;
            font-size: 12px;
            color: #8992a2;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #667085;
            text-decoration: none;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="login-card">

    <div class="brand">

        <img
            src="<?= BASE_URL ?>/assets/images/RoadRescue.png"
            alt="RoadRescue Logo"
            class="brand-logo"
        >

    </div>

    <h4 class="fw-bold mb-2" style="color:#172033;">Welcome Back</h4>
    <p class="text-secondary small mb-4">
        Sign in to access the administration panel.
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger small">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($message === 'account'): ?>
        <div class="alert alert-warning small">
            Your administrator account is inactive or no longer available.
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <div class="mb-3">
            <label class="form-label">Username or Email</label>
            <input type="text"
                   name="identifier"
                   class="form-control"
                   value="<?= e($identifier) ?>"
                   placeholder="Enter username or email"
                   autocomplete="username"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password"
                   name="password"
                   class="form-control"
                   placeholder="Enter your password"
                   autocomplete="current-password"
                   required>
        </div>

        <button type="submit" class="login-btn">
            Sign In to Admin Panel
        </button>
    </form>

    <a href="<?= BASE_URL ?>/index.php" class="back-link">
        <i class="bi bi-arrow-left"></i> Back to Website
    </a>

</div>

</body>
</html>
