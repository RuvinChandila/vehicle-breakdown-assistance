
<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();

require_once __DIR__ . '/report-data.php';

function safe_csv_value($value): string
{
    $value = (string)($value ?? '');

    if ($value !== '' && preg_match('/^[\s]*[=+\-@]/u', $value)) {
        $value = "'" . $value;
    }

    return $value;
}

$filename = 'roadrescue-' . $reportType . '-report-' . $startDate . '-to-' . $endDate . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');

if ($output === false) {
    exit('Unable to generate CSV file.');
}

// UTF-8 BOM helps Excel display special characters correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, array_map('safe_csv_value', $columns));

foreach ($rows as $row) {
    fputcsv($output, array_map('safe_csv_value', $row));
}

fclose($output);
exit;
