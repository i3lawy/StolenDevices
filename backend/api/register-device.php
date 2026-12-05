<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role(...OWNER_ROLES);

$deviceId = register_device($me['id'], $_POST, $_FILES['receipt'] ?? null);

dashboard_ok(['device_id' => $deviceId], 'Device registered.', 201);
