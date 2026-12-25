
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['admin_review_csrf'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    header('Location: index.php?error=' . urlencode('Security validation failed. Please try again.'));
    exit;
}

$reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
$newStatus = trim($_POST['action'] ?? '');

$allowedStatuses = ['published', 'hidden', 'flagged'];

if (!$reviewId || $reviewId < 1 || !in_array($newStatus, $allowedStatuses, true)) {
    header('Location: index.php?error=' . urlencode('Invalid review action.'));
    exit;
}

try {
    $check = $pdo->prepare("SELECT id, review_status FROM reviews WHERE id = ? LIMIT 1");
    $check->execute([$reviewId]);
    $review = $check->fetch(PDO::FETCH_ASSOC);

    if (!$review) {
        header('Location: index.php?error=' . urlencode('Review not found.'));
        exit;
    }

    if ($review['review_status'] === $newStatus) {
        header('Location: view.php?id=' . $reviewId . '&message=' . urlencode('The review already has this status.'));
        exit;
    }

    $update = $pdo->prepare("
        UPDATE reviews
        SET review_status = ?
        WHERE id = ?
    ");

    $update->execute([$newStatus, $reviewId]);

    header('Location: view.php?id=' . $reviewId . '&message=' . urlencode('Review status updated successfully.'));
    exit;

} catch (PDOException $e) {
    error_log('Review moderation error: ' . $e->getMessage());

    header('Location: view.php?id=' . $reviewId . '&error=' . urlencode('Unable to update the review status.'));
    exit;
}
