<?php

declare(strict_types=1);

const LOOKUP_RESULTS = ['clear', 'stolen', 'flagged', 'not_found'];
const ADMIN_ACTIONS = [
    'user_role', 'user_status', 'user_created', 'invite_created', 'invite_revoked',
    'invite_used', 'reset_link_created', 'password_reset',
];

function log_lookup(string $serial, ?int $deviceId, ?int $userId, string $result): void
{
    db_execute(
        'INSERT INTO SERIAL_CHECK_LOG (serial_entered, matched_device_id, user_id, result_returned, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)',
        [$serial, $deviceId, $userId, $result, client_ip(), user_agent()]
    );
}

function log_case(?int $reportId, int $deviceId, ?int $actorId, string $action, ?string $old, ?string $new): void
{
    db_execute(
        'INSERT INTO CASE_ACTIVITY_LOG (report_id, device_id, actor_user_id, action, old_value, new_value, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$reportId, $deviceId, $actorId, $action, $old, $new, client_ip()]
    );
}

function log_admin(?int $actorId, string $action, ?int $targetUserId, ?string $old = null, ?string $new = null): void
{
    db_execute(
        'INSERT INTO ADMIN_ACTIVITY_LOG (actor_user_id, target_user_id, action, old_value, new_value, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)',
        [$actorId, $targetUserId, $action, $old, $new, client_ip()]
    );
}

function add_date_filters(array $filters, string $column, array &$where, array &$params): void
{
    $from = valid_date((string) ($filters['from'] ?? ''));
    if ($from !== null) {
        $where[] = "$column >= TO_TIMESTAMP(?, 'YYYY-MM-DD HH24:MI:SS')";
        $params[] = $from . ' 00:00:00';
    }
    $to = valid_date((string) ($filters['to'] ?? ''));
    if ($to !== null) {
        $where[] = "$column < TO_TIMESTAMP(?, 'YYYY-MM-DD HH24:MI:SS')";
        $params[] = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d 00:00:00');
    }
}

function where_sql(array $where): string
{
    return empty($where) ? '' : ' WHERE ' . implode(' AND ', $where);
}

function case_activity(array $filters, int $limit = 100): array
{
    $where = [];
    $params = [];

    if ((int) ($filters['report'] ?? 0) > 0) {
        $where[] = 'a.report_id = ?';
        $params[] = (int) $filters['report'];
    }
    $q = strtoupper(trim((string) ($filters['q'] ?? '')));
    if ($q !== '') {
        $where[] = "(d.serial_number LIKE ? ESCAPE '!' OR r.report_code LIKE ? ESCAPE '!')";
        $params[] = like_pattern($q);
        $params[] = like_pattern($q);
    }
    add_date_filters($filters, 'a.created_at', $where, $params);

    $limit = max(1, min($limit, 1000));
    return db_fetch_all(
        'SELECT a.activity_id, a.report_id, a.action, a.old_value, a.new_value, a.created_at,
                r.report_code, d.model, d.serial_number,
                u.full_name AS actor_name, u.role AS actor_role
         FROM CASE_ACTIVITY_LOG a
         JOIN DEVICE d ON d.device_id = a.device_id
         LEFT JOIN THEFT_REPORT r ON r.report_id = a.report_id
         LEFT JOIN "USER" u ON u.user_id = a.actor_user_id'
        . where_sql($where)
        . " ORDER BY a.created_at DESC, a.activity_id DESC FETCH FIRST $limit ROWS ONLY",
        $params
    );
}

function admin_activity(array $filters, int $limit = 100): array
{
    $where = [];
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = "(UPPER(ac.full_name) LIKE UPPER(?) ESCAPE '!' OR ac.mobile_number LIKE ? ESCAPE '!'
                 OR UPPER(tg.full_name) LIKE UPPER(?) ESCAPE '!' OR tg.mobile_number LIKE ? ESCAPE '!')";
        array_push($params, like_pattern($q), like_pattern($q), like_pattern($q), like_pattern($q));
    }
    if (in_array($filters['action'] ?? '', ADMIN_ACTIONS, true)) {
        $where[] = 'a.action = ?';
        $params[] = $filters['action'];
    }
    add_date_filters($filters, 'a.created_at', $where, $params);

    $limit = max(1, min($limit, 1000));
    return db_fetch_all(
        'SELECT a.activity_id, a.action, a.old_value, a.new_value, a.ip_address, a.created_at,
                ac.full_name AS actor_name, ac.role AS actor_role,
                tg.full_name AS target_name, tg.mobile_number AS target_mobile
         FROM ADMIN_ACTIVITY_LOG a
         LEFT JOIN "USER" ac ON ac.user_id = a.actor_user_id
         LEFT JOIN "USER" tg ON tg.user_id = a.target_user_id'
        . where_sql($where)
        . " ORDER BY a.created_at DESC, a.activity_id DESC FETCH FIRST $limit ROWS ONLY",
        $params
    );
}

function serial_checks(array $filters, int $limit = 200): array
{
    $where = [];
    $params = [];

    if (($filters['serial'] ?? '') !== '') {
        $where[] = 'l.serial_entered = ?';
        $params[] = $filters['serial'];
    }
    $q = strtoupper(trim((string) ($filters['q'] ?? '')));
    if ($q !== '') {
        $where[] = "l.serial_entered LIKE ? ESCAPE '!'";
        $params[] = like_pattern($q);
    }
    if (in_array($filters['result'] ?? '', LOOKUP_RESULTS, true)) {
        $where[] = 'l.result_returned = ?';
        $params[] = $filters['result'];
    }
    add_date_filters($filters, 'l.checked_at', $where, $params);

    $who = (string) ($filters['who'] ?? '');
    if ($who === 'guest') {
        $where[] = 'l.user_id IS NULL';
    } elseif ($who === 'user') {
        $where[] = 'l.user_id IS NOT NULL';
    }

    $limit = max(1, min($limit, 1000));
    return db_fetch_all(
        'SELECT l.serial_entered, l.result_returned, l.ip_address, l.user_agent, l.checked_at,
                d.model, u.full_name AS user_name, u.role AS user_role, u.mobile_number AS user_mobile
         FROM SERIAL_CHECK_LOG l
         LEFT JOIN DEVICE d ON d.device_id = l.matched_device_id
         LEFT JOIN "USER" u ON u.user_id = l.user_id'
        . where_sql($where)
        . " ORDER BY l.checked_at DESC, l.log_id DESC FETCH FIRST $limit ROWS ONLY",
        $params
    );
}

function checks_today(): array
{
    $row = db_fetch(
        "SELECT COUNT(*) AS total,
                COUNT(CASE WHEN result_returned IN ('stolen', 'flagged') THEN 1 END) AS hits
         FROM SERIAL_CHECK_LOG WHERE checked_at >= TRUNC(CURRENT_DATE)"
    );
    return ['total' => (int) $row['total'], 'hits' => (int) $row['hits']];
}
