<?php

declare(strict_types=1);

const OWNER_ROLES = ['registered_user', 'shop_owner'];
const STAFF_ROLES = ['case_officer', 'admin'];
const ALL_ROLES = ['registered_user', 'shop_owner', 'case_officer', 'admin'];

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('csn_regenerated');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_url() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && $now - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['last_activity'] = time();
    $_SESSION['password_mark'] = password_mark((string) db_value('SELECT password_hash FROM "USER" WHERE user_id = ?', [(int) $user['user_id']]));
}

function password_mark(string $passwordHash): string
{
    return hash_hmac('sha256', $passwordHash, APP_KEY);
}

function logout_user(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);
    session_destroy();
}

function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;
        $id = $_SESSION['user_id'] ?? null;
        if ($id !== null) {
            $row = db_fetch('SELECT user_id, full_name, role, status, password_hash FROM "USER" WHERE user_id = ?', [$id]);
            $sameLogin = $row !== null
                && hash_equals(password_mark($row['password_hash']), (string) ($_SESSION['password_mark'] ?? ''));
            if ($sameLogin && $row['status'] === 'active') {
                $user = ['id' => (int) $row['user_id'], 'name' => $row['full_name'], 'role' => $row['role']];
            } else {
                $_SESSION = [];
            }
        }
    }
    return $user;
}

function home_for_role(string $role): string
{
    if ($role === 'admin') {
        return url('/admin/');
    }
    if ($role === 'case_officer') {
        return url('/officer/');
    }
    return url('/account.php');
}

function require_page_role(string ...$roles): array
{
    $user = current_user();
    if ($user === null) {
        redirect(url('/signin.php'));
    }
    if (!in_array($user['role'], $roles, true)) {
        redirect(home_for_role($user['role']));
    }
    return $user;
}

function require_api_role(string ...$roles): array
{
    $user = current_user();
    if ($user === null) {
        throw new ApiError(t('Sign in to continue.'), 401);
    }
    if (!in_array($user['role'], $roles, true)) {
        throw new ApiError(t("You don't have access to this."), 403);
    }
    return $user;
}

function is_staff(array $user): bool
{
    return in_array($user['role'], STAFF_ROLES, true);
}
