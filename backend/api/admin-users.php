<?php

require __DIR__ . '/../includes/init.php';
require_method('GET');
require_api_role('admin');

json_ok(['stats' => admin_stats(), 'users' => admin_users($_GET)]);
