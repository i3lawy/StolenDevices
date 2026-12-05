<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role(...OWNER_ROLES);

$code = create_report($me['id'], request_input());

dashboard_ok(['report_code' => $code], 'Theft report filed.', 201);
