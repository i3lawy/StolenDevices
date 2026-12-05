<?php

declare(strict_types=1);

function new_token(): string
{
    return bin2hex(random_bytes(32));
}

function is_token(string $token): bool
{
    return preg_match('/^[0-9a-f]{64}$/', $token) === 1;
}

function describe_invite(string $role, ?string $label): string
{
    return $role . ($label === null || $label === '' ? '' : ' · ' . $label);
}

function create_invite(int $adminId, string $role, string $label): array
{
    if (!in_array($role, STAFF_ROLES, true)) {
        throw new ApiError(t('Choose case officer or admin.'), 422, ['role' => t('Choose case officer or admin.')]);
    }
    $label = trim($label);
    if (mb_strlen($label) > 150) {
        throw new ApiError(t('Check the highlighted fields.'), 422, ['label' => t('Keep this under 150 characters.')]);
    }

    $token = new_token();
    $expires = date('Y-m-d H:i:s', time() + INVITE_VALID_HOURS * 3600);

    db_transaction(function () use ($token, $role, $label, $adminId, $expires) {
        db_execute(
            "INSERT INTO STAFF_INVITE (token_hash, role, label, created_by, expires_at)
             VALUES (?, ?, ?, ?, TO_TIMESTAMP(?, 'YYYY-MM-DD HH24:MI:SS'))",
            [hash('sha256', $token), $role, $label === '' ? null : $label, $adminId, $expires]
        );
        log_admin($adminId, 'invite_created', null, null, describe_invite($role, $label));
    });

    return ['token' => $token, 'expires_at' => $expires];
}

function recent_invites(int $limit = 30): array
{
    $limit = max(1, min($limit, 200));
    return db_fetch_all(
        "SELECT i.invite_id, i.role, i.label, i.expires_at, i.created_at,
                c.full_name AS created_by_name, u.full_name AS used_by_name,
                CASE
                    WHEN i.used_at IS NOT NULL THEN 'used'
                    WHEN i.revoked_at IS NOT NULL THEN 'revoked'
                    WHEN i.expires_at <= LOCALTIMESTAMP THEN 'expired'
                    ELSE 'pending'
                END AS state
         FROM STAFF_INVITE i
         JOIN \"USER\" c ON c.user_id = i.created_by
         LEFT JOIN \"USER\" u ON u.user_id = i.used_by
         ORDER BY i.created_at DESC, i.invite_id DESC
         FETCH FIRST $limit ROWS ONLY"
    );
}

function revoke_invite(int $inviteId, int $adminId): void
{
    db_transaction(function () use ($inviteId, $adminId) {
        $invite = db_fetch(
            'SELECT role, label FROM STAFF_INVITE WHERE invite_id = ? AND used_at IS NULL AND revoked_at IS NULL FOR UPDATE',
            [$inviteId]
        );
        if ($invite === null) {
            throw new ApiError(t('This invite was already used or revoked.'), 409);
        }
        db_execute('UPDATE STAFF_INVITE SET revoked_at = LOCALTIMESTAMP WHERE invite_id = ?', [$inviteId]);
        log_admin($adminId, 'invite_revoked', null, describe_invite($invite['role'], $invite['label']), null);
    });
}

function revoke_links_created_by(int $userId): void
{
    db_execute('UPDATE STAFF_INVITE SET revoked_at = LOCALTIMESTAMP WHERE created_by = ? AND used_at IS NULL AND revoked_at IS NULL', [$userId]);
    db_execute('UPDATE PASSWORD_RESET SET used_at = LOCALTIMESTAMP WHERE created_by = ? AND used_at IS NULL', [$userId]);
}

const ISSUER_STILL_ADMIN = "JOIN \"USER\" issuer ON issuer.user_id = l.created_by AND issuer.role = 'admin' AND issuer.status = 'active'";

function find_open_invite(string $token): ?array
{
    if (!is_token($token)) {
        return null;
    }
    return db_fetch(
        'SELECT l.invite_id, l.role, l.label, l.expires_at FROM STAFF_INVITE l ' . ISSUER_STILL_ADMIN . '
         WHERE l.token_hash = ? AND l.used_at IS NULL AND l.revoked_at IS NULL AND l.expires_at > LOCALTIMESTAMP',
        [hash('sha256', $token)]
    );
}

function accept_invite(string $token, array $input): array
{
    return db_transaction(function () use ($token, $input) {
        $invite = null;
        if (is_token($token)) {
            $invite = db_fetch(
                'SELECT l.invite_id, l.role FROM STAFF_INVITE l ' . ISSUER_STILL_ADMIN . '
                 WHERE l.token_hash = ? AND l.used_at IS NULL AND l.revoked_at IS NULL AND l.expires_at > LOCALTIMESTAMP
                 FOR UPDATE',
                [hash('sha256', $token)]
            );
        }
        if ($invite === null) {
            throw new ApiError(t('This invite link is invalid or has expired. Ask an admin for a new one.'), 410);
        }

        $input['role'] = $invite['role'];
        $user = register_user($input, 'invite');

        db_execute('UPDATE STAFF_INVITE SET used_at = LOCALTIMESTAMP, used_by = ? WHERE invite_id = ?', [$user['user_id'], $invite['invite_id']]);
        log_admin($user['user_id'], 'invite_used', $user['user_id'], null, $invite['role']);
        return $user;
    });
}

function create_reset_link(int $adminId, int $userId): array
{
    $user = db_fetch('SELECT full_name FROM "USER" WHERE user_id = ?', [$userId]);
    if ($user === null) {
        throw new ApiError(t('That user no longer exists.'), 404);
    }

    $token = new_token();
    $expires = date('Y-m-d H:i:s', time() + RESET_VALID_HOURS * 3600);

    db_transaction(function () use ($adminId, $userId, $token, $expires) {
        db_execute('UPDATE PASSWORD_RESET SET used_at = LOCALTIMESTAMP WHERE user_id = ? AND used_at IS NULL', [$userId]);
        db_execute(
            "INSERT INTO PASSWORD_RESET (token_hash, user_id, created_by, expires_at)
             VALUES (?, ?, ?, ?, TO_TIMESTAMP(?, 'YYYY-MM-DD HH24:MI:SS'))",
            [hash('sha256', $token), $userId, $adminId, $expires]
        );
        log_admin($adminId, 'reset_link_created', $userId);
    });

    return ['token' => $token, 'expires_at' => $expires, 'name' => $user['full_name']];
}

function find_open_reset(string $token): ?array
{
    if (!is_token($token)) {
        return null;
    }
    return db_fetch(
        'SELECT l.reset_id, l.expires_at, u.user_id, u.full_name
         FROM PASSWORD_RESET l JOIN "USER" u ON u.user_id = l.user_id ' . ISSUER_STILL_ADMIN . '
         WHERE l.token_hash = ? AND l.used_at IS NULL AND l.expires_at > LOCALTIMESTAMP',
        [hash('sha256', $token)]
    );
}

function complete_reset(string $token, string $password): void
{
    if (strlen($password) < 8) {
        throw new ApiError(t('Check the highlighted fields.'), 422, ['password' => t('Use at least 8 characters.')]);
    }
    if (strlen($password) > 72) {
        throw new ApiError(t('Check the highlighted fields.'), 422, ['password' => t('Use 72 characters or fewer.')]);
    }

    db_transaction(function () use ($token, $password) {
        $reset = null;
        if (is_token($token)) {
            $reset = db_fetch(
                'SELECT l.reset_id, l.user_id FROM PASSWORD_RESET l ' . ISSUER_STILL_ADMIN . '
                 WHERE l.token_hash = ? AND l.used_at IS NULL AND l.expires_at > LOCALTIMESTAMP FOR UPDATE',
                [hash('sha256', $token)]
            );
        }
        if ($reset === null) {
            throw new ApiError(t('This reset link is invalid or has expired. Ask an admin for a new one.'), 410);
        }

        db_execute(
            'UPDATE "USER" SET password_hash = ?, failed_login_attempts = 0 WHERE user_id = ?',
            [password_hash($password, PASSWORD_BCRYPT), $reset['user_id']]
        );
        db_execute('UPDATE PASSWORD_RESET SET used_at = LOCALTIMESTAMP WHERE reset_id = ?', [$reset['reset_id']]);
        log_admin((int) $reset['user_id'], 'password_reset', (int) $reset['user_id']);
    });
}
