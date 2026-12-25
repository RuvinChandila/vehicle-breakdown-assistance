<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$redirectToList = BASE_URL . '/admin/bookings/index.php';

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ' . $redirectToList . '?error=' . urlencode('Invalid security token. Please try again.'));
    exit;
}

$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

$newStatus = trim($_POST['booking_status'] ?? '');
$changeNotes = trim($_POST['change_notes'] ?? '');
$adminNotes = trim($_POST['admin_notes'] ?? '');

$allowedStatuses = [
    'pending',
    'confirmed',
    'rejected',
    'in_progress',
    'completed',
    'cancelled'
];

if (!$bookingId || $bookingId < 1) {
    header('Location: ' . $redirectToList . '?error=' . urlencode('Invalid booking ID.'));
    exit;
}

if (!in_array($newStatus, $allowedStatuses, true)) {
    header('Location: ' . $redirectToList . '?error=' . urlencode('Invalid booking status.'));
    exit;
}

if (strlen($changeNotes) > 1000) {
    header('Location: ' . BASE_URL . '/admin/bookings/view.php?id=' . $bookingId . '&error=' . urlencode('Status notes cannot exceed 1000 characters.'));
    exit;
}

try {
    $pdo->beginTransaction();

    // Lock the booking while processing the update.
    $stmt = $pdo->prepare("
        SELECT id, booking_status
        FROM bookings
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new RuntimeException('Booking not found.');
    }

    $oldStatus = $booking['booking_status'];

    // Final statuses cannot be reopened.
    $finalStatuses = ['completed', 'cancelled', 'rejected'];

    if (
        in_array($oldStatus, $finalStatuses, true) &&
        $oldStatus !== $newStatus
    ) {
        throw new RuntimeException(
            'A ' . $oldStatus . ' booking cannot be changed to another status.'
        );
    }

    // Update booking status and administrator notes.
    $updateStmt = $pdo->prepare("
        UPDATE bookings
        SET
            booking_status = ?,
            admin_notes = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");

    $updateStmt->execute([
        $newStatus,
        $adminNotes !== '' ? $adminNotes : null,
        $bookingId
    ]);

    // Record the change only when the status actually changes.
    if ($oldStatus !== $newStatus) {

        $adminId = isset($_SESSION['admin_id'])
            ? (int)$_SESSION['admin_id']
            : null;

        $historyStmt = $pdo->prepare("
            INSERT INTO booking_status_history (
                booking_id,
                old_status,
                new_status,
                changed_by,
                change_notes
            ) VALUES (?, ?, ?, ?, ?)
        ");

        $historyStmt->execute([
            $bookingId,
            $oldStatus,
            $newStatus,
            $adminId,
            $changeNotes !== '' ? $changeNotes : null
        ]);
    }

    $pdo->commit();

    $message = ($oldStatus !== $newStatus)
        ? 'Booking status updated successfully.'
        : 'Booking details saved successfully.';

    header(
        'Location: ' .
        BASE_URL .
        '/admin/bookings/view.php?id=' .
        $bookingId .
        '&success=' .
        urlencode($message)
    );

    exit;

} catch (RuntimeException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header(
        'Location: ' .
        BASE_URL .
        '/admin/bookings/view.php?id=' .
        $bookingId .
        '&error=' .
        urlencode($e->getMessage())
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Booking update error: ' . $e->getMessage());

    header(
        'Location: ' .
        BASE_URL .
        '/admin/bookings/view.php?id=' .
        $bookingId .
        '&error=' .
        urlencode('An unexpected error occurred while updating the booking.')
    );

    exit;
}