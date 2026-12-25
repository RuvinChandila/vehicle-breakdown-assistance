
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/providers/index.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid security token. Please go back and try again.');
}

$id = filter_var($_POST['provider_id'] ?? null, FILTER_VALIDATE_INT);
$action = trim($_POST['action'] ?? '');
$notes = trim($_POST['admin_notes'] ?? '');

if (!$id || $id < 1) {
    header('Location: ' . BASE_URL . '/admin/providers/index.php?error=' . urlencode('Invalid provider.'));
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, registration_status, availability_status
    FROM service_providers
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$provider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    header('Location: ' . BASE_URL . '/admin/providers/index.php?error=' . urlencode('Provider not found.'));
    exit;
}

try {

    switch ($action) {

        case 'approve':

            $stmt = $pdo->prepare("
                UPDATE service_providers
                SET registration_status = 'approved',
                    availability_status = 'active',
                    admin_notes = ?
                WHERE id = ?
            ");
            $stmt->execute([$notes !== '' ? $notes : null, $id]);

            $message = 'Provider approved and activated successfully.';
            break;

        case 'reject':

            $stmt = $pdo->prepare("
                UPDATE service_providers
                SET registration_status = 'rejected',
                    availability_status = 'inactive',
                    admin_notes = ?
                WHERE id = ?
            ");
            $stmt->execute([$notes !== '' ? $notes : null, $id]);

            $message = 'Provider registration rejected.';
            break;

        case 'activate':

            if ($provider['registration_status'] !== 'approved') {
                throw new RuntimeException('Only approved providers can be activated.');
            }

            $stmt = $pdo->prepare("
                UPDATE service_providers
                SET availability_status = 'active'
                WHERE id = ?
            ");
            $stmt->execute([$id]);

            $message = 'Provider activated successfully.';
            break;

        case 'deactivate':

            $stmt = $pdo->prepare("
                UPDATE service_providers
                SET availability_status = 'inactive'
                WHERE id = ?
            ");
            $stmt->execute([$id]);

            $message = 'Provider deactivated successfully.';
            break;

        case 'delete':

            // Protect booking records from accidental deletion.
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE provider_id = ?
            ");
            $stmt->execute([$id]);

            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException(
                    'This provider has booking records. Deactivate the provider instead of deleting it.'
                );
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                DELETE FROM provider_services
                WHERE provider_id = ?
            ");
            $stmt->execute([$id]);

            $stmt = $pdo->prepare("
                DELETE FROM service_providers
                WHERE id = ?
            ");
            $stmt->execute([$id]);

            $pdo->commit();

            $message = 'Provider deleted successfully.';
            break;

        default:
            throw new RuntimeException('Invalid provider action.');
    }

    header(
        'Location: ' . BASE_URL .
        '/admin/providers/index.php?success=' .
        urlencode($message)
    );
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('RoadRescue provider action error: ' . $e->getMessage());

    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Unable to complete the provider action.';

    header(
        'Location: ' . BASE_URL .
        '/admin/providers/view.php?id=' . $id .
        '&error=' . urlencode($message)
    );
    exit;
}
