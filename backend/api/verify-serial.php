<?php

require __DIR__ . '/../includes/init.php';
require_method('GET', 'POST');

$raw = $_SERVER['REQUEST_METHOD'] === 'POST' ? (request_input()['serial'] ?? '') : ($_GET['serial'] ?? '');
$serial = normalize_serial(is_string($raw) ? $raw : '');
if (!is_valid_serial($serial)) {
    throw new ApiError(t('Enter 8–20 letters or digits.'), 422);
}

check_lookup_rate(client_ip());

$result = verify_serial($serial);
$user = current_user();
log_lookup($serial, $result['device_id'], $user['id'] ?? null, $result['status']);

unset($result['device_id']);
json_ok($result);
