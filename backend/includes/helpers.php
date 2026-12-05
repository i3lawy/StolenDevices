<?php

declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    static $base = null;

    if ($base === null) {
        $base = '';
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $file = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $public = str_replace('\\', '/', (string) realpath(FRONTEND_ROOT . '/public'));

        if ($public !== '' && strncasecmp($file, $public, strlen($public)) === 0) {
            $relative = substr($file, strlen($public));
            if ($relative !== '' && str_ends_with($script, $relative)) {
                $base = rtrim(substr($script, 0, -strlen($relative)), '/');
            }
        }
    }
    return $base;
}

function url(string $path): string
{
    return base_url() . $path;
}

// Absolute URL for links shared outside the site (canonical, Open Graph, sitemap).
// Prefers the configured APP_URL so a spoofed Host header cannot change them.
function absolute_url(string $path): string
{
    $origin = APP_URL !== '' ? APP_URL : (is_https() ? 'https' : 'http') . '://' . request_host();
    return $origin . url($path);
}

function asset(string $path): string
{
    $file = FRONTEND_ROOT . '/public' . $path;
    return url(is_file($file) ? $path . '?v=' . filemtime($file) : $path);
}

function app_log(string $level, string $message, array $context = []): void
{
    $line = '[' . date('c') . '] ' . strtoupper($level) . ': ' . $message;
    if (!empty($context)) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    error_log($line);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function show_not_found(): never
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo t('Page not found');
    exit;
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
        . "img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
}

function handle_uncaught_error(Throwable $error): void
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);
        exit(1);
    }

    if ($error instanceof ApiError) {
        json_error($error->getMessage(), $error->status, $error->fields);
    }

    app_log('error', $error->getMessage(), ['file' => $error->getFile() . ':' . $error->getLine()]);
    $message = database_problem($error) ?? t('Something went wrong on our side. Try again in a moment.');

    if (is_api_request()) {
        json_error($message, 500);
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
}

function database_problem(Throwable $error): ?string
{
    if (!$error instanceof OracleError) {
        return null;
    }
    $code = $error->getCode();
    if ($code === 942) {
        return t('The Oracle schema is not ready. Run backend/database/schema.sql.');
    }
    if (in_array($code, [1017, 28000, 28001], true)) {
        return t('Oracle refused the database login. Check the database account settings.');
    }
    return t('The Oracle database is unavailable. Check the application database settings.');
}

function is_api_request(): bool
{
    return str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', base_url() . '/api/');
}

function is_https(): bool
{
    if (TRUST_PROXY && isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        return strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
    }
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function request_host(): string
{
    if (TRUST_PROXY && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
    }
    return $_SERVER['HTTP_HOST'] ?? 'localhost';
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function user_agent(): ?string
{
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return $agent === '' ? null : mb_substr($agent, 0, 255);
}

function site_url(): string
{
    return (is_https() ? 'https' : 'http') . '://' . request_host();
}

function valid_date(string $value): ?string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return ($date !== false && $date->format('Y-m-d') === $value) ? $value : null;
}

function parse_month(string $value): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
        return null;
    }
    return new DateTimeImmutable($value . '-01');
}

function like_pattern(string $search): string
{
    return '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function only_digits_and_letters(string $value): string
{
    return preg_replace('/[\s-]/', '', $value) ?? '';
}
