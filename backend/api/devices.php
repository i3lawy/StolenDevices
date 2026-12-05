<?php

require __DIR__ . '/../includes/init.php';
require_method('GET');
$me = require_api_role(...OWNER_ROLES);

json_ok(['devices' => devices_for_owner($me['id'])]);
