<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

$customerListUrl = BASE_URL . '/admin/customers/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $customerListUrl);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header(
        'Location: ' . $customerListUrl .
        '?error=' . urlencode('Invalid security token. Please try again.')
    );
    exit;
}

$customerId = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
$action = trim($_POST['action'] ?? '');

if (!$customerId || $customerId < 1) {
    header(
        'Location: ' . $customerListUrl .
        '?error=' . urlencode('Invalid customer ID.')
    );
    exit;
}

$statusActions = [
    'activate' => 'active',
    'deactivate' => 'inactive'
];

if (!isset($statusActions[$action])) {
    header(
        'Location: ' . BASE_URL . '/admin/customers/view.php?id=' . $customerId .
        '&error=' . urlencode('Invalid customer action.')
    );
    exit;
}

$newStatus = $statusActions[$action];

try {
    $stmt = $pdo->prepare("
        SELECT id, status
        FROM customers
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$customerId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        throw new RuntimeException('Customer account not found.');
    }

    if ($customer['status'] === $newStatus) {
        $message = $newStatus === 'active'
            ? 'This customer account is already active.'
            : 'This customer account is already inactive.';
    } else {
        $updateStmt = $pdo->prepare("
            UPDATE customers
            SET status = ?
            WHERE id = ?
        ");

        $updateStmt->execute([
            $newStatus,
            $customerId
        ]);

        $message = $newStatus === 'active'
            ? 'Customer account activated successfully.'
            : 'Customer account deactivated successfully.';
    }

    header(
        'Location: ' .
        BASE_URL .
        '/admin/customers/view.php?id=' .
        $customerId .
        '&success=' .
        urlencode($message)
    );

    exit;

} catch (RuntimeException $e) {

    header(
        'Location: ' .
        BASE_URL .
        '/admin/customers/view.php?id=' .
        $customerId .
        '&error=' .
        urlencode($e->getMessage())
    );

    exit;

} catch (Throwable $e) {

    error_log('Customer management error: ' . $e->getMessage());

    header(
        'Location: ' .
        BASE_URL .
        '/admin/customers/view.php?id=' .
        $customerId .
        '&error=' .
        urlencode('An unexpected error occurred while updating the customer.')
    );

    exit;
}