<?php

declare(strict_types=1);

const CASE_STATUSES = ['Under Investigation', 'Assigned', 'Awaiting Evidence', 'Recovered', 'Flagged - Closed'];
const CLOSED_STATUSES = ['Recovered', 'Flagged - Closed'];
const EXPORT_LIMIT = 10000;

function regions(): array
{
    $rows = db_fetch_all('SELECT region_id, region_name FROM REGION ORDER BY region_name');
    return array_column($rows, 'region_name', 'region_id');
}

function open_report_for(int $deviceId): ?string
{
    $code = db_value(
        'SELECT report_code FROM THEFT_REPORT WHERE device_id = ? AND case_status NOT IN (?, ?) FETCH FIRST 1 ROW ONLY',
        [$deviceId, ...CLOSED_STATUSES]
    );
    return $code === null ? null : (string) $code;
}

function create_report(int $userId, array $input): string
{
    $deviceId = (int) ($input['device_id'] ?? 0);
    $regionId = (int) ($input['region_id'] ?? 0);
    $date = (string) ($input['theft_date'] ?? '');
    $details = trim((string) ($input['additional_details'] ?? ''));

    $errors = [];
    $device = db_fetch('SELECT device_id, user_id FROM DEVICE WHERE device_id = ?', [$deviceId]);
    if ($device === null || (int) $device['user_id'] !== $userId) {
        $errors['device_id'] = t('Choose one of your devices.');
    } elseif (open_report_for($deviceId) !== null) {
        $errors['device_id'] = t('This device already has an open report.');
    }
    if (db_value('SELECT 1 FROM REGION WHERE region_id = ?', [$regionId]) === null) {
        $errors['region_id'] = t('Choose the region where it was stolen.');
    }
    if (valid_date($date) === null) {
        $errors['theft_date'] = t('Enter the date it was stolen.');
    } elseif ($date > date('Y-m-d')) {
        $errors['theft_date'] = t("The theft date can't be in the future.");
    }
    if (mb_strlen($details) > 2000) {
        $errors['additional_details'] = t('Keep details under 2,000 characters.');
    }
    if (!empty($errors)) {
        throw new ApiError(t('Check the highlighted fields.'), 422, $errors);
    }

    return db_transaction(function () use ($deviceId, $userId, $regionId, $date, $details) {
        $owner = db_value('SELECT user_id FROM DEVICE WHERE device_id = ? FOR UPDATE', [$deviceId]);
        if ((int) $owner !== $userId || open_report_for($deviceId) !== null) {
            throw new ApiError(t('Check the highlighted fields.'), 409, [
                'device_id' => t((int) $owner !== $userId ? 'Choose one of your devices.' : 'This device already has an open report.'),
            ]);
        }

        $id = db_insert(
            "INSERT INTO THEFT_REPORT (report_code, device_id, reporter_user_id, region_id, theft_date, additional_details)
             VALUES (?, ?, ?, ?, TO_DATE(?, 'YYYY-MM-DD'), ?)",
            'report_id',
            ['TMP-' . bin2hex(random_bytes(6)), $deviceId, $userId, $regionId, $date,
                $details === '' ? null : db_lob($details, false)]
        );
        $code = '#TR-' . (1000 + $id);
        db_execute('UPDATE THEFT_REPORT SET report_code = ? WHERE report_id = ?', [$code, $id]);

        log_case($id, $deviceId, $userId, 'report_filed', null, 'Under Investigation');

        set_device_status_logged($deviceId, 'flagged', $id, $userId);

        db_execute(
            "UPDATE PURCHASE_VERIFICATION SET verification_status = 'cancelled', completed_at = LOCALTIMESTAMP
             WHERE device_id = ? AND verification_status = 'pending'",
            [$deviceId]
        );
        return $code;
    });
}

function reports_for_reporter(int $userId): array
{
    return db_fetch_all(
        'SELECT r.report_code, r.theft_date, r.case_status, r.created_at, d.model, d.serial_number, g.region_name
         FROM THEFT_REPORT r
         JOIN DEVICE d ON d.device_id = r.device_id
         JOIN REGION g ON g.region_id = r.region_id
         WHERE r.reporter_user_id = ?
         ORDER BY r.created_at DESC, r.report_id DESC',
        [$userId]
    );
}

function case_queue(array $filters, int $officerId, int $limit = 100): array
{
    $where = [];
    $params = [];

    if ((int) ($filters['id'] ?? 0) > 0) {
        $where[] = 'r.report_id = ?';
        $params[] = (int) $filters['id'];
        $filters['status'] = 'all';
    }

    $month = parse_month((string) ($filters['month'] ?? ''));
    if ($month !== null) {
        $where[] = "r.created_at >= TO_TIMESTAMP(?, 'YYYY-MM-DD HH24:MI:SS')
                 AND r.created_at < TO_TIMESTAMP(?, 'YYYY-MM-DD HH24:MI:SS')";
        $params[] = $month->format('Y-m-d 00:00:00');
        $params[] = $month->modify('+1 month')->format('Y-m-d 00:00:00');
    }

    $status = (string) ($filters['status'] ?? 'open');
    if ($status === 'open') {
        $where[] = 'r.case_status NOT IN (?, ?)';
        array_push($params, ...CLOSED_STATUSES);
    } elseif (in_array($status, CASE_STATUSES, true)) {
        $where[] = 'r.case_status = ?';
        $params[] = $status;
    }

    if ((int) ($filters['region'] ?? 0) > 0) {
        $where[] = 'r.region_id = ?';
        $params[] = (int) $filters['region'];
    }

    $assigned = (string) ($filters['assigned'] ?? '');
    if ($assigned === 'me') {
        $where[] = 'r.case_officer_id = ?';
        $params[] = $officerId;
    } elseif ($assigned === 'none') {
        $where[] = 'r.case_officer_id IS NULL';
    }

    $q = strtoupper(trim((string) ($filters['q'] ?? '')));
    if ($q !== '') {
        $where[] = "(r.report_code LIKE ? ESCAPE '!' OR d.serial_number LIKE ? ESCAPE '!')";
        $params[] = like_pattern($q);
        $params[] = like_pattern($q);
    }

    $limit = max(1, min($limit, EXPORT_LIMIT));
    return db_fetch_all(
        'SELECT r.report_id, r.report_code, r.theft_date, r.case_status, r.created_at, r.updated_at,
                r.case_officer_id, r.additional_details,
                d.device_id, d.device_type, d.brand, d.model, d.serial_number, d.status AS device_status,
                CASE WHEN d.purchase_receipt IS NOT NULL THEN 1 ELSE 0 END AS has_receipt,
                g.region_name, u.full_name AS reporter_name, u.mobile_number AS reporter_mobile,
                o.full_name AS officer_name
         FROM THEFT_REPORT r
         JOIN DEVICE d ON d.device_id = r.device_id
         JOIN REGION g ON g.region_id = r.region_id
         JOIN "USER" u ON u.user_id = r.reporter_user_id
         LEFT JOIN "USER" o ON o.user_id = r.case_officer_id'
        . where_sql($where)
        . " ORDER BY r.created_at DESC, r.report_id DESC FETCH FIRST $limit ROWS ONLY",
        $params
    );
}

function find_case(int $reportId, int $officerId): ?array
{
    $rows = case_queue(['id' => $reportId], $officerId, 1);
    return $rows[0] ?? null;
}

function case_counts(int $officerId): array
{
    $open = db_fetch(
        "SELECT COUNT(*) AS open_total,
                COUNT(CASE WHEN case_officer_id IS NULL THEN 1 END) AS unassigned,
                COUNT(CASE WHEN case_officer_id = ? THEN 1 END) AS mine,
                COUNT(CASE WHEN case_status = 'Awaiting Evidence' THEN 1 END) AS awaiting
         FROM THEFT_REPORT WHERE case_status NOT IN (?, ?)",
        [$officerId, ...CLOSED_STATUSES]
    );

    return [
        'open' => (int) $open['open_total'],
        'unassigned' => (int) $open['unassigned'],
        'mine' => (int) $open['mine'],
        'awaiting' => (int) $open['awaiting'],
        'recovered_30d' => (int) db_value(
            "SELECT COUNT(*) FROM THEFT_REPORT WHERE case_status = 'Recovered' AND updated_at > LOCALTIMESTAMP - NUMTODSINTERVAL(30, 'DAY')"
        ),
        'blacklisted' => (int) db_value("SELECT COUNT(*) FROM DEVICE WHERE status IN ('stolen', 'flagged')"),
        'hits_24h' => (int) db_value(
            "SELECT COUNT(*) FROM SERIAL_CHECK_LOG
             WHERE result_returned IN ('stolen', 'flagged') AND checked_at > LOCALTIMESTAMP - NUMTODSINTERVAL(1, 'DAY')"
        ),
    ];
}

function user_name(int $userId): ?string
{
    $name = db_value('SELECT full_name FROM "USER" WHERE user_id = ?', [$userId]);
    return $name === null ? null : (string) $name;
}

function update_case_status(int $reportId, string $status, int $officerId): void
{
    if (!in_array($status, CASE_STATUSES, true)) {
        throw new ApiError(t('Choose a case status.'), 422);
    }

    db_transaction(function () use ($reportId, $status, $officerId) {
        $report = db_fetch(
            'SELECT device_id, case_status, case_officer_id FROM THEFT_REPORT WHERE report_id = ? FOR UPDATE',
            [$reportId]
        );
        if ($report === null) {
            throw new ApiError(t('That report no longer exists.'), 404);
        }
        if ($report['case_status'] === $status) {
            return;
        }

        db_execute(
            'UPDATE THEFT_REPORT SET case_status = ?, case_officer_id = COALESCE(case_officer_id, ?) WHERE report_id = ?',
            [$status, $officerId, $reportId]
        );

        $deviceId = (int) $report['device_id'];
        if ($report['case_officer_id'] === null) {
            log_case($reportId, $deviceId, $officerId, 'case_assigned', null, user_name($officerId));
        }
        log_case($reportId, $deviceId, $officerId, 'case_status', $report['case_status'], $status);

        if ($status === 'Flagged - Closed') {
            $deviceStatus = 'flagged';
        } elseif ($status === 'Recovered') {

            $deviceStatus = open_report_for($deviceId) === null ? 'clear' : 'stolen';
        } else {
            $deviceStatus = 'stolen';
        }
        set_device_status_logged($deviceId, $deviceStatus, $reportId, $officerId);
    });
}

function assign_case(int $reportId, int $officerId): void
{
    db_transaction(function () use ($reportId, $officerId) {
        $report = db_fetch(
            'SELECT r.device_id, r.case_status, r.case_officer_id, o.full_name AS officer_name
             FROM THEFT_REPORT r LEFT JOIN "USER" o ON o.user_id = r.case_officer_id
             WHERE r.report_id = ? FOR UPDATE OF r.report_id',
            [$reportId]
        );
        if ($report === null) {
            throw new ApiError(t('That report no longer exists.'), 404);
        }
        if ((int) $report['case_officer_id'] === $officerId) {
            return;
        }

        $newStatus = $report['case_status'] === 'Under Investigation' ? 'Assigned' : $report['case_status'];
        db_execute('UPDATE THEFT_REPORT SET case_officer_id = ?, case_status = ? WHERE report_id = ?', [$officerId, $newStatus, $reportId]);

        $deviceId = (int) $report['device_id'];
        log_case($reportId, $deviceId, $officerId, 'case_assigned', $report['officer_name'], user_name($officerId));
        if ($newStatus !== $report['case_status']) {
            log_case($reportId, $deviceId, $officerId, 'case_status', $report['case_status'], $newStatus);
        }

        if (!in_array($newStatus, CLOSED_STATUSES, true)) {
            set_device_status_logged($deviceId, 'stolen', $reportId, $officerId);
        }
    });
}

function blacklist(string $q = '', int $limit = 100): array
{
    $params = [];
    $search = '';
    if (trim($q) !== '') {
        $search = " AND d.serial_number LIKE ? ESCAPE '!'";
        $params[] = like_pattern(strtoupper(trim($q)));
    }

    $limit = max(1, min($limit, 500));
    return db_fetch_all(
        "SELECT d.device_id, d.device_type, d.brand, d.model, d.serial_number, d.status, d.updated_at,
                u.full_name AS owner_name,
                (SELECT r.report_code FROM THEFT_REPORT r WHERE r.device_id = d.device_id
                 ORDER BY r.created_at DESC FETCH FIRST 1 ROW ONLY) AS last_report
         FROM DEVICE d
         JOIN \"USER\" u ON u.user_id = d.user_id
         WHERE d.status IN ('stolen', 'flagged')" . $search . "
         ORDER BY d.updated_at DESC FETCH FIRST $limit ROWS ONLY",
        $params
    );
}

function set_device_status(int $deviceId, string $status, int $officerId): void
{
    if (!in_array($status, DEVICE_STATUSES, true)) {
        throw new ApiError(t('Choose clear, flagged or stolen.'), 422);
    }
    if (db_value('SELECT 1 FROM DEVICE WHERE device_id = ?', [$deviceId]) === null) {
        throw new ApiError(t('That device no longer exists.'), 404);
    }
    if ($status === 'clear' && open_report_for($deviceId) !== null) {
        throw new ApiError(t('Close the open theft report before clearing this device.'), 409);
    }

    db_transaction(function () use ($deviceId, $status, $officerId) {

        $reportId = db_value(
            'SELECT report_id FROM THEFT_REPORT WHERE device_id = ? ORDER BY created_at DESC, report_id DESC FETCH FIRST 1 ROW ONLY',
            [$deviceId]
        );
        set_device_status_logged($deviceId, $status, $reportId === null ? null : (int) $reportId, $officerId);
    });
}

function set_device_status_logged(int $deviceId, string $status, ?int $reportId, ?int $actorId): void
{
    $old = (string) db_value('SELECT status FROM DEVICE WHERE device_id = ? FOR UPDATE', [$deviceId]);
    if ($old === $status) {
        return;
    }
    db_execute('UPDATE DEVICE SET status = ? WHERE device_id = ?', [$status, $deviceId]);
    log_case($reportId, $deviceId, $actorId, 'device_status', $old, $status);
}
