
<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: ' . BASE_URL . '/');
    exit;
}

if (!verify_customer_csrf()) {

    http_response_code(403);
    exit('Invalid security token.');
}

customer_logout();

header('Location: ' . BASE_URL . '/login.php?logged_out=1');
exit;
