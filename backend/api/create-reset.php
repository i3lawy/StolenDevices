<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role('admin');

$userId = (int) (request_input()['user_id'] ?? 0);
if ($userId === $me['id']) {
    throw new ApiError(t("You can't create a reset link for your own account."), 409);
}
$reset = create_reset_link($me['id'], $userId);

json_ok([
    'link' => site_url() . url('/reset.php?token=') . $reset['token'],
    'name' => $reset['name'],
    'expires_at' => $reset['expires_at'],
], 201);
