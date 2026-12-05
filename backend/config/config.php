<?php

declare(strict_types=1);

define('APP_KEY', getenv('APP_KEY') ?: '');
define('APP_TIMEZONE', 'Asia/Riyadh');
define('TRUST_PROXY', getenv('TRUST_PROXY') === '1');
// Public origin for canonical, Open Graph and sitemap links, e.g. https://example.com
define('APP_URL', rtrim(getenv('APP_URL') ?: '', '/'));

define('DB_CONNECT_STRING', getenv('DB_CONNECT_STRING') ?: '');
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');

define('CONTACT_EMAIL', getenv('CONTACT_EMAIL') ?: 'support@example.com');
define('CONTACT_PHONE', getenv('CONTACT_PHONE') ?: '');

const SESSION_TIMEOUT = 15 * 60;
const LOOKUP_LIMIT_PER_MINUTE = 30;
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_IP_MAX_ATTEMPTS = 30;
const LOGIN_LOCK_SECONDS = 15 * 60;
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
const INVITE_VALID_HOURS = 48;
const RESET_VALID_HOURS = 24;

if (strlen(APP_KEY) < 32) {
    throw new RuntimeException('Set APP_KEY to at least 32 characters before running CheckSerialNum.');
}
