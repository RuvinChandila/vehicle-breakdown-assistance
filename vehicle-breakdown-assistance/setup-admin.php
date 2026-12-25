
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$stmt = $pdo->query("SELECT COUNT(*) FROM admins");
$adminCount = (int)$stmt->fetchColumn();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($adminCount > 0) {
        exit('Administrator already exists. Setup is disabled.');
    }

    require_csrf();

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {

        $error = 'Please complete all required fields.';

    } elseif (!valid_email($email)) {

        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 9) {

        $error = 'Password must contain at least 9 characters.';

    } elseif ($password !== $confirmPassword) {

        $error = 'Passwords do not match.';

    } else {

        try {

            $hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                INSERT INTO admins
                (username, email, password, status)
                VALUES (?, ?, ?, 'active')
            ");

            $stmt->execute([
                $username,
                $email,
                $hash
            ]);

            $success = 'Administrator account created successfully.';

            $adminCount = 1;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'Unable to create administrator account. '
                . 'Check whether the username or email already exists.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Create Administrator</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<div class="container min-vh-100 d-flex align-items-center justify-content-center">

    <div class="card shadow border-0 rounded-4" style="max-width: 480px; width: 100%;">

        <div class="card-body p-4 p-md-5">

            <h3 class="fw-bold mb-2">Administrator Setup</h3>

            <p class="text-secondary mb-4">
                Create your initial system administrator account.
            </p>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <?php if ($success): ?>

                <div class="alert alert-success">
                    <?= e($success) ?>
                </div>

                <a href="<?= BASE_URL ?>/admin/login.php"
                   class="btn btn-primary w-100">
                    Go to Admin Login
                </a>

            <?php elseif ($adminCount > 0): ?>

                <div class="alert alert-warning">
                    An administrator account already exists.
                    Initial setup is disabled.
                </div>

            <?php else: ?>

                <form method="POST">

                    <?= csrf_field() ?>

                    <div class="mb-3">

                        <label class="form-label">Username</label>

                        <input type="text"
                               name="username"
                               class="form-control"
                               maxlength="100"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Email Address</label>

                        <input type="email"
                               name="email"
                               class="form-control"
                               maxlength="150"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Password</label>

                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="9"
                               required>

                        <small class="text-secondary">
                            Minimum 9 characters.
                        </small>

                    </div>

                    <div class="mb-4">

                        <label class="form-label">Confirm Password</label>

                        <input type="password"
                               name="confirm_password"
                               class="form-control"
                               minlength="9"
                               required>

                    </div>

                    <button type="submit"
                            class="btn btn-primary w-100 py-2">
                        Create Administrator
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>
