
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['admin_service_csrf'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    header('Location: index.php?error=' . urlencode('Security validation failed. Please try again.'));
    exit;
}

$serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
$action = trim($_POST['action'] ?? '');

$allowedActions = [
    'activate' => 'active',
    'deactivate' => 'inactive'
];

if (
    !$serviceId ||
    $serviceId < 1 ||
    !isset($allowedActions[$action])
) {
    header('Location: index.php?error=' . urlencode('Invalid service action.'));
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, service_name, status FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$serviceId]);

    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        header('Location: index.php?error=' . urlencode('Service not found.'));
        exit;
    }

    $newStatus = $allowedActions[$action];

    if ($service['status'] === $newStatus) {
        header('Location: index.php?message=' . urlencode('The service already has this status.'));
        exit;
    }

    $update = $pdo->prepare("
        UPDATE services
        SET status = ?
        WHERE id = ?
    ");

    $update->execute([$newStatus, $serviceId]);

    $message = $newStatus === 'active'
        ? 'Service activated successfully.'
        : 'Service deactivated successfully.';

    header('Location: index.php?message=' . urlencode($message));
    exit;

} catch (PDOException $e) {
    error_log('Service status update error: ' . $e->getMessage());

    header('Location: index.php?error=' . urlencode('Unable to update the service status.'));
    exit;
}
