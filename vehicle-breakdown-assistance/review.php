
<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_customer();

$customerId = current_customer_id();
$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);

if (!$bookingId || $bookingId < 1) {
    header('Location: ' . BASE_URL . '/my-bookings.php');
    exit;
}

if (empty($_SESSION['review_csrf_token'])) {
    $_SESSION['review_csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$rating = 5;
$reviewText = '';
$success = false;

/*
|--------------------------------------------------------------------------
| Load booking and existing review
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_reference,
        b.customer_id,
        b.customer_name,
        b.provider_id,
        b.booking_status,
        b.booking_date,
        b.booking_time,
        b.vehicle_type,
        sp.business_name,
        r.id AS review_id,
        r.rating AS existing_rating,
        r.review_text AS existing_review_text,
        r.review_status AS existing_review_status
    FROM bookings b
    LEFT JOIN service_providers sp
        ON sp.id = b.provider_id
    LEFT JOIN reviews r
        ON r.booking_id = b.id
    WHERE b.id = :booking_id
      AND b.customer_id = :customer_id
    LIMIT 1
");

$stmt->execute([
    'booking_id' => $bookingId,
    'customer_id' => $customerId
]);

$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: ' . BASE_URL . '/my-bookings.php?error=' . urlencode('Booking not found.'));
    exit;
}

/*
|--------------------------------------------------------------------------
| Handle review submission
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['review_csrf_token'] ?? '';

    if (
        !is_string($postedToken) ||
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $postedToken)
    ) {
        $errors[] = 'Security validation failed. Please refresh the page and try again.';
    }

    $rating = filter_var(
        $_POST['rating'] ?? null,
        FILTER_VALIDATE_INT
    );
    

    $reviewText = trim($_POST['review_text'] ?? '');

    if (!$rating || $rating < 1 || $rating > 5) {
        $errors[] = 'Please select a rating between 1 and 5 stars.';
    }

    if (mb_strlen($reviewText) > 2000) {
        $errors[] = 'Your review cannot exceed 2,000 characters.';
    }

    if ($booking['booking_status'] !== 'completed') {
        $errors[] = 'You can only review a completed service.';
    }

    if (!empty($booking['review_id'])) {
        $errors[] = 'You have already submitted a review for this booking.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            /*
             * Recheck ownership and completion while locking
             * the booking row to prevent invalid submissions.
             */
            $check = $pdo->prepare("
                SELECT id, customer_id, provider_id, customer_name, booking_status
                FROM bookings
                WHERE id = ?
                  AND customer_id = ?
                FOR UPDATE
            ");

            $check->execute([$bookingId, $customerId]);
            $currentBooking = $check->fetch(PDO::FETCH_ASSOC);

            if (
                !$currentBooking ||
                $currentBooking['booking_status'] !== 'completed'
            ) {
                throw new RuntimeException(
                    'This booking is not eligible for a review.'
                );
            }

            /*
             * The database also enforces one review per booking
             * through the UNIQUE booking_id constraint.
             */
            $duplicate = $pdo->prepare("
                SELECT id
                FROM reviews
                WHERE booking_id = ?
                LIMIT 1
            ");

            $duplicate->execute([$bookingId]);

            if ($duplicate->fetch()) {
                throw new RuntimeException(
                    'A review has already been submitted for this booking.'
                );
            }

            $insert = $pdo->prepare("
                INSERT INTO reviews (
                    booking_id,
                    customer_id,
                    provider_id,
                    customer_name,
                    rating,
                    review_text
                ) VALUES (
                    :booking_id,
                    :customer_id,
                    :provider_id,
                    :customer_name,
                    :rating,
                    :review_text
                )
            ");

            $insert->execute([
                'booking_id' => $bookingId,
                'customer_id' => $customerId,
                'provider_id' => $currentBooking['provider_id'],
                'customer_name' => $currentBooking['customer_name'],
                'rating' => $rating,
                'review_text' => $reviewText !== '' ? $reviewText : null
            ]);

            $pdo->commit();

            unset($_SESSION['review_csrf_token']);

            header(
                'Location: ' . BASE_URL .
                '/my-bookings.php?message=' .
                urlencode('Your review was submitted successfully. Thank you!')
            );
            exit;

        } catch (RuntimeException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Customer review submission error: ' . $e->getMessage());

            if ($e->getCode() === '23000') {
                $errors[] = 'A review has already been submitted for this booking.';
            } else {
                $errors[] = 'Unable to submit your review right now. Please try again.';
            }
        }
    }
}

$pageTitle = 'Write a Review';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | RoadRescue</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7fb;
            color: #172033;
        }

        .review-container {
            max-width: 760px;
            margin: 45px auto;
            padding: 0 15px;
        }

        .review-card {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(20, 30, 50, .05);
        }

        .review-card-header {
            padding: 25px;
            background: #172033;
            color: #fff;
        }

        .review-card-header h2 {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .review-card-header p {
            color: #c4ccda;
            font-size: 13px;
            margin: 0;
        }

        .review-card-body {
            padding: 28px;
        }

        .booking-summary {
            padding: 17px;
            background: #f8f9fb;
            border: 1px solid #edf0f5;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .summary-label {
            color: #8792a5;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .summary-value {
            color: #172033;
            font-size: 13px;
            font-weight: 750;
        }

        .rating-options {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 7px;
        }

        .rating-options input {
            display: none;
        }

        .rating-options label {
            font-size: 38px;
            color: #d7dce5;
            cursor: pointer;
            line-height: 1;
            transition: color .15s ease;
        }

        .rating-options label:hover,
        .rating-options label:hover ~ label,
        .rating-options input:checked ~ label {
            color: #f4b400;
        }

        .rating-help {
            color: #8792a5;
            font-size: 12px;
            margin-top: 9px;
        }

        .review-card .form-label {
            font-size: 13px;
            font-weight: 750;
        }

        .review-card .form-control {
            font-size: 13px;
            padding: 12px;
        }

        .submit-review-btn {
            background: #e63946;
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 12px 22px;
            font-size: 13px;
            font-weight: 800;
        }

        .submit-review-btn:hover {
            background: #c92e3a;
            color: #fff;
        }

        .review-status-message {
            padding: 25px;
            background: #f8f9fb;
            border-radius: 10px;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="review-container">

    <a href="<?= BASE_URL ?>/my-bookings.php"
       class="btn btn-light border btn-sm mb-3">
        ← Back to My Bookings
    </a>

    <div class="review-card">

        <div class="review-card-header">
            <h2>Share Your Experience</h2>
            <p>Your feedback helps other customers choose reliable service providers.</p>
        </div>

        <div class="review-card-body">

            <div class="booking-summary">
                <div class="row g-3">

                    <div class="col-md-6">
                        <div class="summary-label">Booking Reference</div>
                        <div class="summary-value">
                            <?= e($booking['booking_reference']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="summary-label">Service Provider</div>
                        <div class="summary-value">
                            <?= e($booking['business_name'] ?? 'Provider unavailable') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="summary-label">Vehicle</div>
                        <div class="summary-value">
                            <?= e($booking['vehicle_type']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="summary-label">Booking Date</div>
                        <div class="summary-value">
                            <?= e(date('d M Y', strtotime($booking['booking_date']))) ?>
                        </div>
                    </div>

                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($booking['booking_status'] !== 'completed'): ?>

                <div class="review-status-message">
                    <h5 class="fw-bold">Service Not Completed Yet</h5>
                    <p class="text-muted small mb-0">
                        You can submit a review after your booking has been marked as completed.
                    </p>
                </div>

            <?php elseif (!empty($booking['review_id'])): ?>

                <div class="review-status-message">
                    <h5 class="fw-bold text-success">Review Already Submitted</h5>
                    <p class="text-muted small mb-2">
                        Thank you for sharing your experience.
                    </p>
                    <div class="text-warning fs-4">
                        <?= str_repeat('★', (int)$booking['existing_rating']) ?>
                    </div>
                    <span class="badge bg-secondary">
                        <?= e(ucfirst($booking['existing_review_status'])) ?>
                    </span>
                </div>

            <?php else: ?>

                <form method="POST"
                      action="<?= BASE_URL ?>/review.php?booking_id=<?= (int)$bookingId ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION['review_csrf_token']) ?>">

                    <div class="mb-4">
                        <label class="form-label">How would you rate the service?</label>

                        <div class="rating-options">

                        <?php for ($i = 5; $i >= 1; $i--): ?>

                            <input
                                type="radio"
                                id="rating<?= $i ?>"
                                name="rating"
                                value="<?= $i ?>"
                                <?= (int)$rating === $i ? 'checked' : '' ?>
                                required
                            >

                            <label for="rating<?= $i ?>" title="<?= $i ?> stars">
                                ★
                            </label>

                        <?php endfor; ?>

                        </div>

                        <div class="rating-help">
                            1 = Poor, 2 = Fair, 3 = Good, 4 = Very Good, 5 = Excellent
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="review_text" class="form-label">
                            Write Your Review
                            <span class="text-muted fw-normal">(Optional)</span>
                        </label>

                        <textarea
                            name="review_text"
                            id="review_text"
                            class="form-control"
                            rows="5"
                            maxlength="2000"
                            placeholder="Tell us about your experience with this service provider..."
                        ><?= e($reviewText) ?></textarea>

                        <div class="form-text">
                            Maximum 2,000 characters.
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="submit-review-btn">
                            Submit Review
                        </button>

                        <a href="<?= BASE_URL ?>/my-bookings.php"
                           class="btn btn-light border">
                            Cancel
                        </a>
                    </div>

                </form>

            <?php endif; ?>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
