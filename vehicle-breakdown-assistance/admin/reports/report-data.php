
<?php

/*
|--------------------------------------------------------------------------
| RoadRescue - Report Data
|--------------------------------------------------------------------------
| Loads report table records and chart summaries based on the selected
| report type and date range.
|--------------------------------------------------------------------------
*/

// Available report types
$reportTypes = [
    'bookings'  => 'Booking Reports',
    'providers' => 'Service Provider Reports',
    'customers' => 'Customer Reports',
    'reviews'   => 'Review Reports'
];

// Selected report type
$reportType = $_GET['type'] ?? 'bookings';

if (!isset($reportTypes[$reportType])) {
    $reportType = 'bookings';
}

// Default reporting period: last 30 days
$today = date('Y-m-d');
$defaultStart = date('Y-m-d', strtotime('-30 days'));

$startDate = $_GET['start_date'] ?? $defaultStart;
$endDate = $_GET['end_date'] ?? $today;

// Validate actual calendar dates
$validateDate = static function ($date) {
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsedDate !== false
        && $parsedDate->format('Y-m-d') === $date;
};

if (
    !$validateDate($startDate) ||
    !$validateDate($endDate) ||
    $startDate > $endDate
) {
    $startDate = $defaultStart;
    $endDate = $today;
}

$startDateTime = $startDate . ' 00:00:00';
$endDateTime = $endDate . ' 23:59:59';

$reportTitle = $reportTypes[$reportType];

$columns = [];
$rows = [];

// Chart data shared structure
$chartData = [
    'distribution' => [
        'title' => 'Record Distribution',
        'labels' => [],
        'values' => []
    ],
    'trend' => [
        'title' => 'Activity Over Time',
        'labels' => [],
        'values' => []
    ]
];

// Helper: create chart trend data
$buildTrendData = static function ($data) {
    $labels = [];
    $values = [];

    foreach ($data as $item) {
        $date = $item['report_day'];

        $labels[] = date('d M', strtotime($date));
        $values[] = (int)$item['total'];
    }

    return [
        'labels' => $labels,
        'values' => $values
    ];
};

// Helper: build a distribution array with zero values
$buildDistribution = static function ($labels, $counts) {
    $values = [];

    foreach ($labels as $label) {
        $values[] = (int)($counts[$label] ?? 0);
    }

    return [
        'labels' => $labels,
        'values' => $values
    ];
};


/*
|--------------------------------------------------------------------------
| BOOKING REPORT
|--------------------------------------------------------------------------
*/

switch ($reportType) {

    case 'bookings':

        $columns = [
            'Booking Reference',
            'Customer',
            'Customer Mobile',
            'Service Provider',
            'Vehicle Type',
            'Assistance Type',
            'Booking Date',
            'Booking Time',
            'Status'
        ];

        // Main table data
        $stmt = $pdo->prepare("
            SELECT
                b.booking_reference,
                b.customer_name,
                b.customer_mobile,
                sp.business_name,
                b.vehicle_type,
                b.assistance_type,
                b.booking_date,
                b.booking_time,
                b.booking_status
            FROM bookings b
            LEFT JOIN service_providers sp
                ON sp.id = b.provider_id
            WHERE b.booking_date BETWEEN :start_date AND :end_date
            ORDER BY
                b.booking_date DESC,
                b.booking_time DESC,
                b.id DESC
        ");

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = [
                $row['booking_reference'],
                $row['customer_name'],
                $row['customer_mobile'],
                $row['business_name'] ?? 'Provider unavailable',
                $row['vehicle_type'],
                $row['assistance_type'],
                $row['booking_date'],
                $row['booking_time'],
                ucfirst(str_replace('_', ' ', $row['booking_status']))
            ];
        }

        // Booking status distribution
        $bookingStatuses = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'rejected' => 'Rejected',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled'
        ];

        $stmt = $pdo->prepare("
            SELECT
                booking_status,
                COUNT(*) AS total
            FROM bookings
            WHERE booking_date BETWEEN :start_date AND :end_date
            GROUP BY booking_status
        ");

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        $statusCounts = [];

        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statusCounts[$item['booking_status']] = (int)$item['total'];
        }

        $chartData['distribution'] = [
            'title' => 'Bookings by Status',
            'labels' => array_values($bookingStatuses),
            'values' => array_map(
                static fn($key) => $statusCounts[$key] ?? 0,
                array_keys($bookingStatuses)
            )
        ];

        // Daily booking activity
        $stmt = $pdo->prepare("
            SELECT
                booking_date AS report_day,
                COUNT(*) AS total
            FROM bookings
            WHERE booking_date BETWEEN :start_date AND :end_date
            GROUP BY booking_date
            ORDER BY booking_date ASC
        ");

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        $chartData['trend'] = [
            'title' => 'Daily Booking Activity',
            ...$buildTrendData($stmt->fetchAll(PDO::FETCH_ASSOC))
        ];

        break;


    /*
    |--------------------------------------------------------------------------
    | SERVICE PROVIDER REPORT
    |--------------------------------------------------------------------------
    */

    case 'providers':

        $columns = [
            'Business Name',
            'Owner Name',
            'Contact Number',
            'Email',
            'City',
            'District',
            'Registration Status',
            'Availability Status',
            'Registration Date'
        ];

        // Main table data
        $stmt = $pdo->prepare("
            SELECT
                business_name,
                owner_name,
                contact_number,
                email,
                city,
                district,
                registration_status,
                availability_status,
                created_at
            FROM service_providers
            WHERE created_at BETWEEN :start_date AND :end_date
            ORDER BY created_at DESC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = [
                $row['business_name'],
                $row['owner_name'],
                $row['contact_number'],
                $row['email'] ?? '',
                $row['city'] ?? '',
                $row['district'] ?? '',
                ucfirst($row['registration_status']),
                ucfirst($row['availability_status']),
                $row['created_at']
            ];
        }

        // Registration status distribution
        $providerStatuses = [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected'
        ];

        $stmt = $pdo->prepare("
            SELECT
                registration_status,
                COUNT(*) AS total
            FROM service_providers
            WHERE created_at BETWEEN :start_date AND :end_date
            GROUP BY registration_status
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        $statusCounts = [];

        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statusCounts[$item['registration_status']] = (int)$item['total'];
        }

        $chartData['distribution'] = [
            'title' => 'Providers by Registration Status',
            'labels' => array_values($providerStatuses),
            'values' => array_map(
                static fn($key) => $statusCounts[$key] ?? 0,
                array_keys($providerStatuses)
            )
        ];

        // Daily provider registrations
        $stmt = $pdo->prepare("
            SELECT
                DATE(created_at) AS report_day,
                COUNT(*) AS total
            FROM service_providers
            WHERE created_at BETWEEN :start_date AND :end_date
            GROUP BY DATE(created_at)
            ORDER BY report_day ASC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        $chartData['trend'] = [
            'title' => 'Daily Provider Registrations',
            ...$buildTrendData($stmt->fetchAll(PDO::FETCH_ASSOC))
        ];

        break;


    /*
    |--------------------------------------------------------------------------
    | CUSTOMER REPORT
    |--------------------------------------------------------------------------
    */

    case 'customers':

        $columns = [
            'Customer Name',
            'Mobile Number',
            'Email',
            'Account Status',
            'Registration Date'
        ];

        // Main table data
        $stmt = $pdo->prepare("
            SELECT
                full_name,
                mobile_number,
                email,
                status,
                created_at
            FROM customers
            WHERE created_at BETWEEN :start_date AND :end_date
            ORDER BY created_at DESC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = [
                $row['full_name'],
                $row['mobile_number'],
                $row['email'],
                ucfirst($row['status']),
                $row['created_at']
            ];
        }

        // Account status distribution
        $customerStatuses = [
            'active' => 'Active',
            'inactive' => 'Inactive'
        ];

        $stmt = $pdo->prepare("
            SELECT
                status,
                COUNT(*) AS total
            FROM customers
            WHERE created_at BETWEEN :start_date AND :end_date
            GROUP BY status
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        $statusCounts = [];

        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statusCounts[$item['status']] = (int)$item['total'];
        }

        $chartData['distribution'] = [
            'title' => 'Customers by Account Status',
            'labels' => array_values($customerStatuses),
            'values' => array_map(
                static fn($key) => $statusCounts[$key] ?? 0,
                array_keys($customerStatuses)
            )
        ];

        // Daily customer registrations
        $stmt = $pdo->prepare("
            SELECT
                DATE(created_at) AS report_day,
                COUNT(*) AS total
            FROM customers
            WHERE created_at BETWEEN :start_date AND :end_date
            GROUP BY DATE(created_at)
            ORDER BY report_day ASC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        $chartData['trend'] = [
            'title' => 'Daily Customer Registrations',
            ...$buildTrendData($stmt->fetchAll(PDO::FETCH_ASSOC))
        ];

        break;


    /*
    |--------------------------------------------------------------------------
    | REVIEW REPORT
    |--------------------------------------------------------------------------
    */

    case 'reviews':

        $columns = [
            'Customer Name',
            'Service Provider',
            'Booking Reference',
            'Rating',
            'Review',
            'Review Status',
            'Submitted Date'
        ];

        // Main table data
        $stmt = $pdo->prepare("
            SELECT
                r.customer_name,
                sp.business_name,
                b.booking_reference,
                r.rating,
                r.review_text,
                r.review_status,
                r.created_at
            FROM reviews r
            LEFT JOIN service_providers sp
                ON sp.id = r.provider_id
            LEFT JOIN bookings b
                ON b.id = r.booking_id
            WHERE r.created_at BETWEEN :start_date AND :end_date
            ORDER BY r.created_at DESC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = [
                $row['customer_name'],
                $row['business_name'] ?? 'Provider unavailable',
                $row['booking_reference'] ?? 'Unavailable',
                (int)$row['rating'] . '/5',
                $row['review_text'] ?? '',
                ucfirst($row['review_status']),
                $row['created_at']
            ];
        }

        // Review rating distribution
        $stmt = $pdo->prepare("
            SELECT
                rating,
                COUNT(*) AS total
            FROM reviews
            WHERE created_at BETWEEN :start_date AND :end_date
            GROUP BY rating
            ORDER BY rating ASC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        $ratingCounts = [];

        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $ratingCounts[(int)$item['rating']] = (int)$item['total'];
        }

        $ratingLabels = [
            1 => '1 Star',
            2 => '2 Stars',
            3 => '3 Stars',
            4 => '4 Stars',
            5 => '5 Stars'
        ];

        $chartData['distribution'] = [
            'title' => 'Reviews by Rating',
            'labels' => array_values($ratingLabels),
            'values' => array_map(
                static fn($rating) => $ratingCounts[$rating] ?? 0,
                array_keys($ratingLabels)
            )
        ];

        // Daily review activity
        $stmt = $pdo->prepare("
            SELECT
                DATE(created_at) AS report_day,
                COUNT(*) AS total
            FROM reviews
            WHERE created_at BETWEEN :start_date AND :end_date
            GROUP BY DATE(created_at)
            ORDER BY report_day ASC
        ");

        $stmt->execute([
            'start_date' => $startDateTime,
            'end_date' => $endDateTime
        ]);

        $chartData['trend'] = [
            'title' => 'Daily Review Activity',
            ...$buildTrendData($stmt->fetchAll(PDO::FETCH_ASSOC))
        ];

        break;
}

// Total number of records
$totalRecords = count($rows);
