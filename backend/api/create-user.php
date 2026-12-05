<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role('admin');

$input = request_input();
$user = db_transaction(function () use ($input, $me) {
    $user = register_user($input, 'admin');
    log_admin($me['id'], 'user_created', $user['user_id'], null, $user['role']);
    return $user;
});

dashboard_ok(['user_id' => $user['user_id']], 'Account created.', 201);
