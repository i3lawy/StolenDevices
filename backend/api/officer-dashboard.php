<?php

require __DIR__ . '/../includes/init.php';
require_method('GET');
$me = require_api_role(...STAFF_ROLES);

json_ok(['counts' => case_counts($me['id']), 'queue' => case_queue($_GET, $me['id'])]);
