<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role('admin');

$inviteId = (int) (request_input()['invite_id'] ?? 0);
revoke_invite($inviteId, $me['id']);

dashboard_ok(['invite_id' => $inviteId], 'Invite revoked.');
