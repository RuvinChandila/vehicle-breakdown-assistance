
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

function search_response($success, $message, $data = [], $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'providers' => $data
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    search_response(false, 'Invalid request method.', [], 405);
}

if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    search_response(false, 'Database connection unavailable.', [], 500);
}

$location = $_SESSION['customer_location'] ?? null;

if (
    !$location ||
    !isset($location['latitude'], $location['longitude'])
) {
    search_response(false, 'Please select your location first.', [], 400);
}

$latitude = filter_var(
    $location['latitude'],
    FILTER_VALIDATE_FLOAT
);

$longitude = filter_var(
    $location['longitude'],
    FILTER_VALIDATE_FLOAT
);

if (
    $latitude === false ||
    $longitude === false ||
    $latitude < -90 ||
    $latitude > 90 ||
    $longitude < -180 ||
    $longitude > 180
) {
    search_response(false, 'Your saved location is invalid.', [], 400);
}

$radius = filter_input(
    INPUT_GET,
    'radius',
    FILTER_VALIDATE_INT
);

$allowedRadii = [5, 10, 15, 25, 50, 100];

if ($radius === false || $radius === null || !in_array($radius, $allowedRadii, true)) {
    $radius = 10;
}

$minRating = filter_input(INPUT_GET, 'min_rating', FILTER_VALIDATE_INT);

if ($minRating === false || $minRating === null || $minRating < 0 || $minRating > 5) {
    $minRating = 0;
}

$allowedSorts = ['nearest', 'rating', 'name_asc', 'name_desc'];
$sort = $_GET['sort'] ?? 'nearest';

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'nearest';
}

$serviceId = filter_input(
    INPUT_GET,
    'service_id',
    FILTER_VALIDATE_INT
);

if ($serviceId === false || $serviceId === null || $serviceId < 1) {
    $serviceId = null;
}

try {

    $distanceSql = "
        (
            6371 * ACOS(
                LEAST(
                    1,
                    GREATEST(
                        -1,
                        COS(RADIANS(:lat1))
                        * COS(RADIANS(sp.latitude))
                        * COS(RADIANS(sp.longitude) - RADIANS(:lon1))
                        + SIN(RADIANS(:lat2))
                        * SIN(RADIANS(sp.latitude))
                    )
                )
            )
        )
    ";

    $sql = "
        SELECT
            sp.id,
            sp.business_name,
            sp.contact_number,
            sp.email,
            sp.address,
            sp.province,
            sp.district,
            sp.city,
            sp.latitude,
            sp.longitude,
            sp.description,
            {$distanceSql} AS distance_km,

            COALESCE(MAX(rv.avg_rating), 0) AS avg_rating,
            COALESCE(MAX(rv.review_count), 0) AS review_count,

            GROUP_CONCAT(
                DISTINCT s.service_name
                ORDER BY s.service_name
                SEPARATOR ', '
            ) AS services

        FROM service_providers sp

        LEFT JOIN (
            SELECT provider_id,
                   ROUND(AVG(rating), 1) AS avg_rating,
                   COUNT(*) AS review_count
            FROM reviews
            WHERE review_status = 'published'
            GROUP BY provider_id
        ) rv ON rv.provider_id = sp.id

        LEFT JOIN provider_services ps
            ON ps.provider_id = sp.id

        LEFT JOIN services s
            ON s.id = ps.service_id
            AND s.status = 'active'

        WHERE
            sp.registration_status = 'approved'
            AND sp.availability_status = 'active'

            AND EXISTS (
                SELECT 1
                FROM provider_services available_ps
                INNER JOIN services available_s
                    ON available_s.id = available_ps.service_id
                WHERE available_ps.provider_id = sp.id
                    AND available_s.status = 'active'
            )
    ";

    if ($serviceId !== null) {
        $sql .= "
            AND EXISTS (
                SELECT 1
                FROM provider_services filter_ps
                INNER JOIN services filter_s
                    ON filter_s.id = filter_ps.service_id
                WHERE filter_ps.provider_id = sp.id
                    AND filter_ps.service_id = :service_id
                    AND filter_s.status = 'active'
            )
        ";
    }

    $orderBy = [
        'nearest'   => 'distance_km ASC',
        'rating'    => 'avg_rating DESC, review_count DESC, distance_km ASC',
        'name_asc'  => 'sp.business_name ASC',
        'name_desc' => 'sp.business_name DESC'
    ][$sort];

    $sql .= "
        GROUP BY sp.id
        HAVING distance_km <= :radius
           AND avg_rating >= :min_rating
        ORDER BY {$orderBy}
        LIMIT 100
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(':lat1', (float)$latitude);
    $stmt->bindValue(':lon1', (float)$longitude);
    $stmt->bindValue(':lat2', (float)$latitude);
    $stmt->bindValue(':radius', (int)$radius, PDO::PARAM_INT);
    $stmt->bindValue(':min_rating', (int)$minRating, PDO::PARAM_INT);

    if ($serviceId !== null) {
        $stmt->bindValue(':service_id', (int)$serviceId, PDO::PARAM_INT);
    }

    $stmt->execute();

    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($providers as &$provider) {

        $provider['id'] = (int)$provider['id'];

        $provider['latitude'] = (float)$provider['latitude'];

        $provider['longitude'] = (float)$provider['longitude'];

        $provider['avg_rating'] = (float)$provider['avg_rating'];
        $provider['review_count'] = (int)$provider['review_count'];

        $provider['distance_km'] = round(
            (float)$provider['distance_km'],
            2
        );

        $provider['services'] = $provider['services'] ?? 'Services not listed';
    }

    unset($provider);

    search_response(
        true,
        count($providers) . ' provider(s) found.',
        $providers
    );

} catch (PDOException $exception) {

    error_log('Provider search error: ' . $exception->getMessage());

    search_response(
        false,
        'Something went wrong while searching. Please try again.',
        [],
        500
    );
}
