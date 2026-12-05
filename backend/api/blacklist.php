<?php

require __DIR__ . '/../includes/init.php';
require_method('GET', 'POST');
$me = require_api_role(...STAFF_ROLES);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_ok(['devices' => blacklist((string) ($_GET['q'] ?? ''))]);
}

require_same_origin();
$input = request_input();
$deviceId = (int) ($input['device_id'] ?? 0);
set_device_status($deviceId, (string) ($input['status'] ?? ''), $me['id']);

dashboard_ok(['device_id' => $deviceId], 'Device status updated.');
