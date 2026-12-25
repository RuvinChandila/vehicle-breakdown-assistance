
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

require_once __DIR__ . '/report-data.php';

$totalRecords = count($rows);

$exportUrl = 'export.php?' . http_build_query([
    'type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate
]);

$pageTitle = 'Reports Management';

/*
|--------------------------------------------------------------------------
| Build chart data from the existing report rows
|--------------------------------------------------------------------------
| Bookings:
|   8 = booking status
|
| Providers:
|   6 = registration status
|   7 = availability status
|
| Customers:
|   3 = customer status
|
| Reviews:
|   3 = rating
|   5 = review status
|--------------------------------------------------------------------------
*/

$buildChartGroup = function ($title, $columnIndex, $rows, $type = 'status') {

    $counts = [];

    foreach ($rows as $row) {

        $value = trim((string)($row[$columnIndex] ?? ''));

        if ($value === '') {
            $value = 'Unknown';
        }

        if ($type === 'rating') {

            preg_match('/[1-5]/', $value, $matches);

            $rating = isset($matches[0])
                ? (int)$matches[0]
                : 0;

            $label = $rating > 0
                ? $rating . ($rating === 1 ? ' Star' : ' Stars')
                : 'Unrated';

        } else {

            $label = ucwords(
                str_replace(
                    ['_', '-'],
                    ' ',
                    strtolower($value)
                )
            );
        }

        $counts[$label] = ($counts[$label] ?? 0) + 1;
    }

    if ($type === 'rating') {
        uksort($counts, function ($a, $b) {
            return (int)$b <=> (int)$a;
        });
    } else {
        ksort($counts);
    }

    $total = array_sum($counts);
    $items = [];

    foreach ($counts as $label => $count) {

        $percentage = $total > 0
            ? round(($count / $total) * 100, 1)
            : 0;

        $items[] = [
            'label' => $label,
            'count' => $count,
            'percentage' => $percentage
        ];
    }

    return [
        'title' => $title,
        'total' => $total,
        'items' => $items
    ];
};

/*
|--------------------------------------------------------------------------
| Select charts according to report type
|--------------------------------------------------------------------------
*/

$chartGroups = [];

switch ($reportType) {

    case 'bookings':

        $chartGroups[] = $buildChartGroup(
            'Booking Status Distribution',
            8,
            $rows
        );

        break;

    case 'providers':

        $chartGroups[] = $buildChartGroup(
            'Provider Registration Status',
            6,
            $rows
        );

        $chartGroups[] = $buildChartGroup(
            'Provider Availability Status',
            7,
            $rows
        );

        break;

    case 'customers':

        $chartGroups[] = $buildChartGroup(
            'Customer Account Status',
            3,
            $rows
        );

        break;

    case 'reviews':

        $chartGroups[] = $buildChartGroup(
            'Customer Rating Distribution',
            3,
            $rows,
            'rating'
        );

        $chartGroups[] = $buildChartGroup(
            'Review Moderation Status',
            5,
            $rows
        );

        break;
}

/*
|--------------------------------------------------------------------------
| Print orientation
|--------------------------------------------------------------------------
*/

$printLandscape = in_array(
    $reportType,
    ['bookings', 'providers', 'reviews'],
    true
);

$formattedStartDate = date('d M Y', strtotime($startDate));
$formattedEndDate = date('d M Y', strtotime($endDate));

$generatedAt = date('d M Y, h:i A');

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | RoadRescue Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin.css">

    <style>

        /* =====================================================
           PAGE HEADING
        ===================================================== */

        .report-page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .report-page-heading h1 {
            color: #172033;
            font-size: 24px;
            font-weight: 850;
            margin-bottom: 6px;
        }

        .report-page-heading p {
            color: #8792a5;
            font-size: 13px;
            margin: 0;
        }

        /* =====================================================
           FILTERS
        ===================================================== */

        .report-filter {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .report-filter .form-control,
        .report-filter .form-select {
            min-height: 42px;
            font-size: 12px;
        }

        .report-filter .form-label {
            font-size: 12px;
            font-weight: 700;
            color: #49566b;
        }

        /* =====================================================
           SUMMARY
        ===================================================== */

        .report-summary {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 20px;
        }

        .report-summary-label {
            color: #8792a5;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .report-summary-value {
            color: #172033;
            font-size: 29px;
            font-weight: 850;
        }

        .report-summary-description {
            color: #929bad;
            font-size: 11px;
            margin-top: 5px;
        }

        /* =====================================================
           CHARTS
        ===================================================== */

        .report-chart-section {
            margin-bottom: 22px;
        }

        .report-chart-heading {
            font-size: 17px;
            font-weight: 800;
            color: #172033;
            margin-bottom: 15px;
        }

        .report-chart-card {
            background: #fff;
            border: 1px solid #e9edf3;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .report-chart-title {
            font-size: 14px;
            font-weight: 800;
            color: #172033;
            margin-bottom: 5px;
        }

        .report-chart-subtitle {
            font-size: 11px;
            color: #929bad;
            margin-bottom: 22px;
        }

        .chart-item {
            margin-bottom: 17px;
        }

        .chart-item:last-child {
            margin-bottom: 0;
        }

        .chart-item-info {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
            margin-bottom: 7px;
        }

        .chart-item-label {
            font-size: 12px;
            font-weight: 650;
            color: #48556b;
        }

        .chart-item-count {
            font-size: 12px;
            font-weight: 800;
            color: #172033;
            white-space: nowrap;
        }

        .chart-track {
            height: 11px;
            background: #edf0f5;
            border-radius: 20px;
            overflow: hidden;
        }

        .chart-bar {
            height: 100%;
            min-width: 2px;
            border-radius: 20px;
            background: #dc3545;
        }

        .chart-bar:nth-child(odd) {
            background: #dc3545;
        }

        .chart-percentage {
            font-size: 10px;
            color: #929bad;
            margin-top: 5px;
        }

        .chart-empty {
            color: #929bad;
            font-size: 12px;
            padding: 15px 0;
        }

        /* =====================================================
           TABLE
        ===================================================== */

        .report-table {
            min-width: 850px;
        }

        .report-table th {
            white-space: nowrap;
        }

        .report-table td {
            vertical-align: middle;
        }

        .report-empty {
            padding: 45px 15px;
            text-align: center;
            color: #8792a5;
        }

        .report-empty h6 {
            font-weight: 800;
        }

        .report-period {
            color: #8792a5;
            font-size: 12px;
        }

        /* =====================================================
           ACTION BUTTONS
        ===================================================== */

        .report-actions {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
        }

        .report-actions .btn {
            font-size: 12px;
            font-weight: 750;
            padding: 9px 14px;
        }

        /* =====================================================
           PRINT HEADER
        ===================================================== */

        .print-report-header {
            display: none;
        }

        .print-report-footer {
            display: none;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .report-page-heading {
                align-items: flex-start;
            }

            .report-summary-value {
                font-size: 24px;
            }

            .report-chart-card {
                padding: 16px;
            }

        }

        /* =====================================================
           PROFESSIONAL PRINT LAYOUT
        ===================================================== */

        @media print {

            body {
                background: #fff !important;
                color: #111 !important;
                font-family: Arial, Helvetica, sans-serif !important;
                font-size: 10px !important;
            }

            /* Remove admin interface */

            .admin-sidebar,
            .admin-topbar,
            .admin-overlay,
            .report-filter,
            .report-actions,
            .no-print {
                display: none !important;
            }

            /* Full-width print content */

            .admin-layout,
            .admin-main,
            .admin-content {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #fff !important;
            }

            /* Print heading */

            .print-report-header {
                display: flex !important;
                justify-content: space-between;
                align-items: center;
                gap: 20px;
                border-bottom: 2px solid #222;
                padding-bottom: 12px;
                margin-bottom: 18px;
            }

            .print-brand {
                display: flex;
                align-items: center;
                gap: 12px;
            }

            .print-brand img {
                width: auto;
                height: 43px;
                max-width: 130px;
                object-fit: contain;
            }

            .print-brand-name {
                font-size: 20px;
                font-weight: 800;
                color: #111;
            }

            .print-brand-subtitle {
                font-size: 9px;
                color: #555;
                margin-top: 3px;
            }

            .print-header-right {
                text-align: right;
                font-size: 9px;
                line-height: 1.7;
                color: #333;
            }

            .print-report-title {
                font-size: 18px;
                font-weight: 800;
                margin: 0 0 5px;
                color: #111;
            }

            .print-report-period {
                font-size: 10px;
                color: #444;
                margin: 0;
            }

            /* Print summary */

            .report-summary {
                border: 1px solid #bbb !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 12px !important;
                margin-bottom: 16px !important;
                break-inside: avoid;
            }

            .report-summary-label {
                font-size: 9px !important;
                color: #555 !important;
            }

            .report-summary-value {
                font-size: 23px !important;
                color: #111 !important;
            }

            .report-summary-description {
                color: #555 !important;
                font-size: 9px !important;
            }

            /* Print charts */

            .report-chart-section {
                margin-bottom: 18px !important;
            }

            .report-chart-heading {
                font-size: 13px !important;
                color: #111 !important;
                margin-bottom: 10px !important;
            }

            .report-chart-card {
                border: 1px solid #bbb !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 13px !important;
                height: auto !important;
                break-inside: avoid;
            }

            .report-chart-title {
                font-size: 11px !important;
                color: #111 !important;
            }

            .report-chart-subtitle {
                font-size: 8px !important;
                color: #555 !important;
                margin-bottom: 13px !important;
            }

            .chart-item {
                margin-bottom: 11px !important;
                break-inside: avoid;
            }

            .chart-item-label,
            .chart-item-count {
                font-size: 9px !important;
                color: #111 !important;
            }

            .chart-track {
                height: 9px !important;
                background: #e5e5e5 !important;
                border: 1px solid #ccc !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .chart-bar {
                background: #555 !important;
                border-radius: 0 !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .chart-percentage {
                font-size: 8px !important;
                color: #555 !important;
            }

            /* Report table */

            .admin-panel {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
            }

            .admin-panel-header {
                padding: 0 0 10px !important;
                background: #fff !important;
                border-bottom: 1px solid #999 !important;
            }

            .admin-panel-header h5 {
                font-size: 12px !important;
                color: #111 !important;
            }

            .admin-panel-header small {
                color: #555 !important;
                font-size: 8px !important;
            }

            .admin-panel-body {
                padding: 0 !important;
                overflow: visible !important;
            }

            .admin-table-wrap,
            .report-table-wrap {
                overflow: visible !important;
                width: 100% !important;
            }

            .report-table {
                width: 100% !important;
                min-width: 0 !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
                font-size: 8px !important;
            }

            .report-table thead {
                display: table-header-group;
            }

            .report-table tfoot {
                display: table-footer-group;
            }

            .report-table tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .report-table th,
            .report-table td {
                padding: 6px 5px !important;
                border: 1px solid #bbb !important;
                color: #111 !important;
                font-size: 8px !important;
                white-space: normal !important;
                overflow-wrap: anywhere !important;
                background: #fff !important;
            }

            .report-table th {
                font-weight: 800 !important;
                background: #eee !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .report-empty {
                padding: 20px !important;
            }

            /* Print footer */

            .print-report-footer {
                display: block !important;
                margin-top: 18px;
                padding-top: 8px;
                border-top: 1px solid #aaa;
                font-size: 8px;
                color: #555;
                text-align: center;
            }

            /* Remove unnecessary visual effects */

            * {
                box-shadow: none !important;
                text-shadow: none !important;
            }

            a {
                color: #111 !important;
                text-decoration: none !important;
            }

        }

    </style>

</head>

<body>

<div class="admin-layout">

    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <main class="admin-main">

        <!-- ADMIN TOPBAR -->

        <header class="admin-topbar">

            <div class="d-flex align-items-center gap-3">

                <button
                    type="button"
                    class="admin-mobile-toggle"
                    id="adminMenuToggle"
                    aria-label="Toggle navigation"
                >
                    <i class="bi bi-list"></i>
                </button>

                <div class="admin-topbar-title">
                    Reports Management
                </div>

            </div>

            <div class="admin-topbar-right">

                <span>
                    <span class="admin-status-dot"></span>
                    System Online
                </span>

                <strong>
                    <?= e($_SESSION['admin_username'] ?? 'Administrator') ?>
                </strong>

            </div>

        </header>

        <div class="admin-content">

            <!-- PRINT HEADER: ONLY VISIBLE WHEN PRINTING -->

            <div class="print-report-header">

                <div class="print-brand">

                    <img
                        src="<?= BASE_URL ?>/assets/images/RoadRescue.png"
                        alt="RoadRescue"
                    >

                    <div>

                        <div class="print-brand-name">
                            RoadRescue
                        </div>

                        <div class="print-brand-subtitle">
                            Vehicle Breakdown Assistance System
                        </div>

                    </div>

                </div>

                <div class="print-header-right">

                    <strong>OFFICIAL SYSTEM REPORT</strong>

                    <div>
                        Generated: <?= e($generatedAt) ?>
                    </div>

                    <div>
                        Prepared by:
                        <?= e($_SESSION['admin_username'] ?? 'Administrator') ?>
                    </div>

                </div>

            </div>

            <!-- PAGE HEADING -->

            <div class="report-page-heading no-print">

                <div>

                    <h1>
                        Reports Management
                    </h1>

                    <p>
                        Generate, analyse, print and download RoadRescue reports.
                    </p>

                </div>

                <div class="report-actions">

                    <a href="<?= e($exportUrl) ?>" class="btn btn-success">

                        <i class="bi bi-filetype-csv me-1"></i>
                        Download CSV

                    </a>

                    <button
                        type="button"
                        class="btn btn-outline-dark"
                        onclick="printReport()"
                    >

                        <i class="bi bi-printer-fill me-1"></i>
                        Print Report

                    </button>

                </div>

            </div>

            <!-- PRINT REPORT TITLE -->

            <div class="d-none d-print-block mb-3">

                <h1 class="print-report-title">
                    <?= e($reportTitle) ?>
                </h1>

                <p class="print-report-period">
                    Reporting Period:
                    <?= e($formattedStartDate) ?>
                    to
                    <?= e($formattedEndDate) ?>
                </p>

            </div>

            <!-- FILTERS -->

            <div class="report-filter no-print">

                <form method="GET" action="index.php">

                    <div class="row g-3 align-items-end">

                        <div class="col-lg-4">

                            <label class="form-label">
                                Report Type
                            </label>

                            <select name="type" class="form-select">

                                <?php foreach ($reportTypes as $key => $label): ?>

                                    <option
                                        value="<?= e($key) ?>"
                                        <?= $reportType === $key ? 'selected' : '' ?>
                                    >
                                        <?= e($label) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-lg-3">

                            <label class="form-label">
                                Start Date
                            </label>

                            <input
                                type="date"
                                name="start_date"
                                class="form-control"
                                value="<?= e($startDate) ?>"
                                required
                            >

                        </div>

                        <div class="col-lg-3">

                            <label class="form-label">
                                End Date
                            </label>

                            <input
                                type="date"
                                name="end_date"
                                class="form-control"
                                value="<?= e($endDate) ?>"
                                min="<?= e($startDate) ?>"
                                required
                            >

                        </div>

                        <div class="col-lg-2">

                            <button
                                type="submit"
                                class="btn btn-danger w-100"
                            >
                                <i class="bi bi-funnel-fill me-1"></i>
                                Generate
                            </button>

                        </div>

                    </div>

                </form>

            </div>

            <!-- SUMMARY -->

            <div class="report-summary">

                <div class="row align-items-center g-3">

                    <div class="col-md-6">

                        <div class="report-summary-label">
                            SELECTED REPORT
                        </div>

                        <div
                            class="report-summary-value"
                            style="font-size:20px;"
                        >
                            <?= e($reportTitle) ?>
                        </div>

                        <div class="report-summary-description">

                            <i class="bi bi-calendar3 me-1"></i>

                            Period:
                            <?= e($formattedStartDate) ?>
                            to
                            <?= e($formattedEndDate) ?>

                        </div>

                    </div>

                    <div class="col-md-6 text-md-end">

                        <div class="report-summary-label">
                            TOTAL RECORDS FOUND
                        </div>

                        <div class="report-summary-value">
                            <?= number_format($totalRecords) ?>
                        </div>

                        <div class="report-summary-description">
                            Records matching the selected report and date range.
                        </div>

                    </div>

                </div>

            </div>

            <!-- CHART VISUALIZATIONS -->

            <section class="report-chart-section">

            <div class="row g-3">

                    <?php foreach ($chartGroups as $chart): ?>

                        <div class="<?= count($chartGroups) === 1 ? 'col-12' : 'col-lg-6' ?>">

                            <div class="report-chart-card">

                                <div class="report-chart-title">
                                    <?= e($chart['title']) ?>
                                </div>

                                <div class="report-chart-subtitle">

                                    <?= number_format($chart['total']) ?>
                                    records analysed

                                </div>

                                <?php if (empty($chart['items'])): ?>

                                    <div class="chart-empty">
                                        No chart data is available for this report.
                                    </div>

                                <?php else: ?>

                                    <?php foreach ($chart['items'] as $item): ?>

                                        <div class="chart-item">

                                            <div class="chart-item-info">

                                                <span class="chart-item-label">
                                                    <?= e($item['label']) ?>
                                                </span>

                                                <span class="chart-item-count">

                                                    <?= number_format($item['count']) ?>

                                                </span>

                                            </div>

                                            <div
                                                class="chart-track"
                                                role="progressbar"
                                                aria-valuenow="<?= (float)$item['percentage'] ?>"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                            >

                                                <div
                                                    class="chart-bar"
                                                    style="width: <?= max(0, min(100, (float)$item['percentage'])) ?>%;"
                                                ></div>

                                            </div>

                                            <div class="chart-percentage">

                                                <?= number_format($item['percentage'], 1) ?>%
                                                of total records

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- DETAILED REPORT TABLE -->

            <div class="admin-panel">

                <div class="admin-panel-header">

                    <div>

                        <h5 class="mb-1">

                            <i class="bi bi-table me-2"></i>
                            <?= e($reportTitle) ?>

                        </h5>

                        <small class="text-muted">
                            Generated on <?= e($generatedAt) ?>
                        </small>

                    </div>

                </div>

                <div class="admin-panel-body p-0">

                    <div class="admin-table-wrap report-table-wrap">

                        <table class="admin-table report-table">

                            <thead>

                                <tr>

                                    <?php foreach ($columns as $column): ?>

                                        <th>
                                            <?= e($column) ?>
                                        </th>

                                    <?php endforeach; ?>

                                </tr>

                            </thead>

                            <tbody>

                                <?php if (empty($rows)): ?>

                                    <tr>

                                        <td colspan="<?= max(1, count($columns)) ?>">

                                            <div class="report-empty">

                                                <i class="bi bi-inbox fs-2"></i>

                                                <h6 class="mt-2">
                                                    No records found
                                                </h6>

                                                <p class="mb-0">
                                                    Try selecting a different date range.
                                                </p>

                                            </div>

                                        </td>

                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($rows as $row): ?>

                                        <tr>

                                            <?php foreach ($row as $value): ?>

                                                <td>
                                                    <?= e($value ?? '') ?>
                                                </td>

                                            <?php endforeach; ?>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

            <!-- PRINT FOOTER -->

            <div class="print-report-footer">

                RoadRescue – Vehicle Breakdown Assistance System

                <br>

                This report was generated electronically by the administration system.

            </div>

        </div>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<script>

/* =====================================================
   MOBILE SIDEBAR
===================================================== */

const menuToggle = document.getElementById('adminMenuToggle');
const sidebar = document.getElementById('adminSidebar');
const overlay = document.getElementById('adminOverlay');

if (menuToggle && sidebar && overlay) {

    menuToggle.addEventListener('click', () => {
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    });

    overlay.addEventListener('click', () => {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    });

}

/* =====================================================
   PROFESSIONAL REPORT PRINTING
===================================================== */

function printReport() {

    const reportType = <?= json_encode($reportType) ?>;

    const isLandscape = <?= $printLandscape ? 'true' : 'false' ?>;

    /*
     * Booking, provider and review reports contain more columns.
     * Use landscape for better readability.
     *
     * Customer reports use portrait because they contain fewer columns.
     */

    const orientation = isLandscape ? 'landscape' : 'portrait';

    let printStyle = document.getElementById('dynamicPrintStyle');

    if (!printStyle) {

        printStyle = document.createElement('style');

        printStyle.id = 'dynamicPrintStyle';

        document.head.appendChild(printStyle);

    }

    printStyle.textContent = `
        @media print {
            @page {
                size: A4 ${orientation};
                margin: 12mm;
            }
        }
    `;

    /*
     * Set a meaningful document title.
     * This also gives the saved PDF a useful filename in most browsers.
     */

    const originalTitle = document.title;

    document.title = 'RoadRescue - <?= e($reportTitle) ?> - <?= e($startDate) ?> to <?= e($endDate) ?>';

    window.print();

    window.onafterprint = function () {

        document.title = originalTitle;

        window.onafterprint = null;

    };

}

</script>

</body>
</html>
