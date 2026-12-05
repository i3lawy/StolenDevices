<?php

declare(strict_types=1);

const USER_STATUSES = ['active', 'suspended', 'locked'];

const DUMMY_HASH = '$2y$10$Fjk..seBHZOQlTg2s5Tr8u/UyX2Bf4oV0N.F2bb2dWoUW/RcOT4.W';

function attempt_login(string $mobile, string $password): array
{
    $mobile = only_digits_and_letters($mobile);
    if ($mobile === '' || strlen($mobile) > 20 || $password === '') {
        throw new ApiError(t('Mobile number or password is incorrect.'), 401);
    }

    $ip = client_ip();
    db_execute('DELETE FROM LOGIN_ATTEMPT WHERE attempted_at < LOCALTIMESTAMP - NUMTODSINTERVAL(1, \'DAY\')');
    db_execute('INSERT INTO LOGIN_ATTEMPT (mobile_number, ip_address) VALUES (?, ?)', [$mobile, $ip]);
    $recent = db_fetch(
        "SELECT COUNT(*) AS from_ip, COUNT(CASE WHEN mobile_number = ? THEN 1 END) AS for_number
         FROM LOGIN_ATTEMPT WHERE ip_address = ? AND attempted_at > LOCALTIMESTAMP - NUMTODSINTERVAL(?, 'SECOND')",
        [$mobile, $ip, LOGIN_LOCK_SECONDS]
    );
    if ((int) $recent['for_number'] > LOGIN_MAX_ATTEMPTS || (int) $recent['from_ip'] > LOGIN_IP_MAX_ATTEMPTS) {
        throw new ApiError(t('Too many failed attempts. Try again in {n} min.', ['n' => intdiv(LOGIN_LOCK_SECONDS, 60)]), 429);
    }

    $user = db_fetch(
        'SELECT user_id, full_name, role, status, preferred_language, password_hash, failed_login_attempts
         FROM "USER" WHERE mobile_number = ?',
        [$mobile]
    );

    if ($user === null) {
        password_verify($password, DUMMY_HASH);
        throw new ApiError(t('Mobile number or password is incorrect.'), 401);
    }

    if (!password_verify($password, $user['password_hash'])) {

        db_execute('UPDATE "USER" SET failed_login_attempts = LEAST(failed_login_attempts + 1, 255) WHERE user_id = ?', [$user['user_id']]);
        throw new ApiError(t('Mobile number or password is incorrect.'), 401);
    }

    db_execute('DELETE FROM LOGIN_ATTEMPT WHERE mobile_number = ? AND ip_address = ?', [$mobile, $ip]);

    if ($user['status'] !== 'active') {
        throw new ApiError(t('This account is {status}. Contact support to restore access.', ['status' => t($user['status'])]), 403);
    }

    if ((int) $user['failed_login_attempts'] > 0) {
        db_execute('UPDATE "USER" SET failed_login_attempts = 0 WHERE user_id = ?', [$user['user_id']]);
    }

    return [
        'user_id' => (int) $user['user_id'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
        'preferred_language' => $user['preferred_language'] ?? 'English',
    ];
}

function admin_stats(): array
{
    $roles = array_fill_keys(ALL_ROLES, 0);
    foreach (db_fetch_all('SELECT role, COUNT(*) AS n FROM "USER" GROUP BY role') as $row) {
        $roles[$row['role']] = (int) $row['n'];
    }

    return [
        'roles' => $roles,
        'users' => array_sum($roles),
        'restricted' => (int) db_value(
            "SELECT COUNT(*) FROM \"USER\" WHERE status <> 'active' OR failed_login_attempts >= ?",
            [LOGIN_MAX_ATTEMPTS]
        ),
        'devices' => (int) db_value('SELECT COUNT(*) FROM DEVICE'),
        'blacklisted' => (int) db_value("SELECT COUNT(*) FROM DEVICE WHERE status IN ('stolen', 'flagged')"),
        'open_reports' => (int) db_value('SELECT COUNT(*) FROM THEFT_REPORT WHERE case_status NOT IN (?, ?)', CLOSED_STATUSES),
        'lookups_24h' => (int) db_value('SELECT COUNT(*) FROM SERIAL_CHECK_LOG WHERE checked_at > LOCALTIMESTAMP - NUMTODSINTERVAL(1, \'DAY\')'),
        'hits_24h' => (int) db_value(
            "SELECT COUNT(*) FROM SERIAL_CHECK_LOG
             WHERE result_returned IN ('stolen', 'flagged') AND checked_at > LOCALTIMESTAMP - NUMTODSINTERVAL(1, 'DAY')"
        ),
    ];
}

function admin_users(array $filters, int $limit = 100): array
{
    $where = [];
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = "(UPPER(u.full_name) LIKE UPPER(?) ESCAPE '!' OR u.mobile_number LIKE ? ESCAPE '!')";
        $params[] = like_pattern($q);
        $params[] = like_pattern($q);
    }
    if (in_array($filters['role'] ?? '', ALL_ROLES, true)) {
        $where[] = 'u.role = ?';
        $params[] = $filters['role'];
    }
    if (in_array($filters['status'] ?? '', USER_STATUSES, true)) {
        $where[] = 'u.status = ?';
        $params[] = $filters['status'];
    }

    $limit = max(1, min($limit, 500));
    return db_fetch_all(
        'SELECT u.user_id, u.full_name, u.mobile_number, u.role, u.status, u.failed_login_attempts, u.created_at,
                CASE WHEN u.cr_document IS NOT NULL THEN 1 ELSE 0 END AS has_cr,
                (SELECT COUNT(*) FROM DEVICE d WHERE d.user_id = u.user_id) AS devices
         FROM "USER" u'
        . where_sql($where)
        . " ORDER BY u.created_at DESC, u.user_id DESC FETCH FIRST $limit ROWS ONLY",
        $params
    );
}

function admin_update_user(int $adminId, int $userId, string $role, string $status): void
{
    if ($userId === $adminId) {
        throw new ApiError(t("You can't change your own role or status."), 409);
    }
    if (!in_array($role, ALL_ROLES, true)) {
        throw new ApiError(t('Choose a role.'), 422);
    }
    if (!in_array($status, USER_STATUSES, true)) {
        throw new ApiError(t('Choose a status.'), 422);
    }

    db_transaction(function () use ($adminId, $userId, $role, $status) {
        $before = db_fetch('SELECT role, status, failed_login_attempts, mobile_number FROM "USER" WHERE user_id = ? FOR UPDATE', [$userId]);
        if ($before === null) {
            throw new ApiError(t('That user no longer exists.'), 404);
        }

        db_execute(
            "UPDATE \"USER\" SET role = ?, status = ?,
                    failed_login_attempts = CASE WHEN ? = 'active' THEN 0 ELSE failed_login_attempts END
             WHERE user_id = ?",
            [$role, $status, $status, $userId]
        );
        if ($status === 'active') {

            db_execute('DELETE FROM LOGIN_ATTEMPT WHERE mobile_number = ?', [$before['mobile_number']]);
        }

        if ($before['role'] === 'admin' && ($role !== 'admin' || $status !== 'active')) {
            revoke_links_created_by($userId);
        }

        if ($before['role'] !== $role) {
            log_admin($adminId, 'user_role', $userId, $before['role'], $role);
        }
        if ($before['status'] !== $status) {
            log_admin($adminId, 'user_status', $userId, $before['status'], $status);
        } elseif ($status === 'active' && (int) $before['failed_login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
            log_admin($adminId, 'user_status', $userId, 'sign-in lock', 'active');
        }
    });
}
