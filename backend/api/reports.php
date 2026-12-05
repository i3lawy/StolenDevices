<?php

require __DIR__ . '/../includes/init.php';
require_method('GET');
$me = require_api_role(...OWNER_ROLES, ...STAFF_ROLES);

if (is_staff($me)) {
    json_ok(['reports' => case_queue($_GET, $me['id'])]);
}
json_ok(['reports' => reports_for_reporter($me['id'])]);
