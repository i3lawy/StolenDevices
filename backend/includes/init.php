<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('FRONTEND_ROOT', dirname(APP_ROOT) . '/frontend');

require APP_ROOT . '/config/config.php';

require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/lang.php';
require APP_ROOT . '/includes/database.php';
require APP_ROOT . '/includes/api.php';
require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/view.php';
require APP_ROOT . '/includes/uploads.php';
require APP_ROOT . '/includes/audit.php';
require APP_ROOT . '/includes/serials.php';
require APP_ROOT . '/includes/registration.php';
require APP_ROOT . '/includes/users.php';
require APP_ROOT . '/includes/devices.php';
require APP_ROOT . '/includes/reports.php';
require APP_ROOT . '/includes/invites.php';

date_default_timezone_set(APP_TIMEZONE);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler('handle_uncaught_error');

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_session();
}
lang_init();
