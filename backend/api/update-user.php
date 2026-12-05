<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role('admin');

$input = request_input();
$userId = (int) ($input['user_id'] ?? 0);
admin_update_user($me['id'], $userId, (string) ($input['role'] ?? ''), (string) ($input['status'] ?? ''));

dashboard_ok(['user_id' => $userId], 'User updated.');
