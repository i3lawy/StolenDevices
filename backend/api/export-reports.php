<?php

require __DIR__ . '/../includes/init.php';
require_method('GET');
$me = require_api_role(...STAFF_ROLES);

$rows = case_queue($_GET, $me['id'], EXPORT_LIMIT);

$month = parse_month((string) ($_GET['month'] ?? ''));
$filename = 'theft-reports-' . ($month !== null ? $month->format('Y-m') : date('Y-m-d')) . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, no-store');

function csv_cell($value): string
{
    $value = (string) ($value ?? '');
    if ($value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        return "'" . $value;
    }
    return $value;
}

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, [
    t('Report'), t('Filed'), t('Date stolen'), t('Case status'), t('Region'),
    t('Type'), t('Brand'), t('Model'), t('Serial'), t('Device status'),
    t('Reporter'), t('Mobile number'), t('Officer'), t('Details'),
]);
foreach ($rows as $r) {
    fputcsv($out, array_map('csv_cell', [
        $r['report_code'],
        substr((string) $r['created_at'], 0, 16),
        $r['theft_date'],
        t($r['case_status']),
        t($r['region_name']),
        t($r['device_type']),
        $r['brand'],
        $r['model'],
        $r['serial_number'],
        t(ucfirst($r['device_status'])),
        $r['reporter_name'],
        $r['reporter_mobile'],
        $r['officer_name'] ?? '',
        $r['additional_details'] ?? '',
    ]));
}
fclose($out);
