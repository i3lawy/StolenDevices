<?php

declare(strict_types=1);

function normalize_serial(string $raw): string
{
    return preg_replace('/[^A-Z0-9]/', '', strtoupper($raw)) ?? '';
}

function is_valid_serial(string $serial): bool
{
    return preg_match('/^[A-Z0-9]{8,20}$/', $serial) === 1;
}

function verify_serial(string $serial): array
{

    $row = db_fetch(
        'SELECT d.device_id, d.device_type, d.model, d.status,
                r.report_code, r.theft_date, g.region_name,
                CASE WHEN r.case_status NOT IN (?, ?) THEN 1 ELSE 0 END AS report_open
         FROM DEVICE d
         LEFT JOIN THEFT_REPORT r ON r.device_id = d.device_id
         LEFT JOIN REGION g ON g.region_id = r.region_id
         WHERE d.serial_number = ?
         ORDER BY report_open DESC, r.created_at DESC, r.report_id DESC
         FETCH FIRST 1 ROW ONLY',
        [...CLOSED_STATUSES, $serial]
    );

    if ($row === null) {
        return ['serial' => $serial, 'status' => 'not_found', 'device_id' => null,
                'device' => null, 'report' => null, 'checked_at' => gmdate('c')];
    }

    $hasOpenReport = $row['report_code'] !== null && (bool) $row['report_open'];
    $status = $row['status'];
    if ($status === 'clear' && $hasOpenReport) {
        $status = 'stolen';
    }

    $report = null;
    if ($row['report_code'] !== null && ($status !== 'clear' || $hasOpenReport)) {
        $report = [
            'code' => $row['report_code'],
            'theft_date' => $row['theft_date'],
            'region' => $row['region_name'],
        ];
    }

    if ($report !== null) {
        $reference = $report['code'];
    } else {
        $reference = $status === 'clear' ? 'Registered' : '—';
    }

    return [
        'serial' => $serial,
        'status' => $status,
        'device_id' => (int) $row['device_id'],
        'device' => ['model' => $row['model'], 'type' => $row['device_type'], 'reference' => $reference],
        'report' => $report,
        'checked_at' => gmdate('c'),
    ];
}

function check_lookup_rate(string $ip): void
{
    $recent = (int) db_value(
        'SELECT COUNT(*) FROM SERIAL_CHECK_LOG WHERE ip_address = ? AND checked_at > LOCALTIMESTAMP - NUMTODSINTERVAL(1, \'MINUTE\')',
        [$ip]
    );

    if ($recent >= LOOKUP_LIMIT_PER_MINUTE) {
        app_log('warning', 'Lookup rate limit hit', ['ip' => $ip, 'count' => $recent]);
        header('Retry-After: 60');
        throw new ApiError(t('Too many lookups from your network. Wait a minute and try again.'), 429);
    }
}
