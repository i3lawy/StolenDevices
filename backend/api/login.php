<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();

$input = request_input();
$user = attempt_login((string) ($input['mobile'] ?? ''), (string) ($input['password'] ?? ''));

login_user($user);
lang_set(lang_from_preference($user['preferred_language']));

json_ok(['redirect' => home_for_role($user['role']), 'user' => ['name' => $user['full_name'], 'role' => $user['role']]]);
