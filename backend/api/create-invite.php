<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role('admin');

$input = request_input();
$invite = create_invite($me['id'], (string) ($input['role'] ?? ''), (string) ($input['label'] ?? ''));

json_ok([
    'link' => site_url() . url('/invite.php?token=') . $invite['token'],
    'expires_at' => $invite['expires_at'],
], 201);
