<?php

declare(strict_types=1);

class ApiError extends RuntimeException
{
    public int $status;
    public array $fields;

    public function __construct(string $message, int $status = 400, array $fields = [])
    {
        parent::__construct($message);
        $this->status = $status;
        $this->fields = $fields;
    }
}

function json_ok(array $data, int $status = 200): never
{
    send_json(['ok' => true, 'data' => $data], $status);
}

function dashboard_ok(array $data, string $message, int $status = 200): never
{
    $_SESSION['dashboard_notice'] = $message;
    json_ok($data, $status);
}

function json_error(string $message, int $status = 400, array $fields = []): never
{
    $body = ['ok' => false, 'error' => $message];
    if (!empty($fields)) {
        $body['fields'] = $fields;
    }
    send_json($body, $status);
}

function send_json(array $body, int $status): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_method(string ...$allowed): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        throw new ApiError(t('Method not allowed.'), 405);
    }
}

function require_same_origin(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? null;

    if ($origin !== null) {
        $host = parse_url($origin, PHP_URL_HOST);
        $port = parse_url($origin, PHP_URL_PORT);
        $originHost = $host . ($port ? ':' . $port : '');
        if (strcasecmp($originHost, request_host()) !== 0) {
            throw new ApiError(t('Cross-site request blocked.'), 403);
        }
    } elseif ($site !== null && !in_array($site, ['same-origin', 'none'], true)) {
        throw new ApiError(t('Cross-site request blocked.'), 403);
    }
}

function request_input(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== false) {
        $data = json_decode(file_get_contents('php://input') ?: '', true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}
