<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();

$input = request_input();
complete_reset((string) ($input['token'] ?? ''), (string) ($input['password'] ?? ''));

json_ok(['redirect' => url('/signin.php?reset=1')]);
