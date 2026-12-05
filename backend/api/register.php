<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();

$user = register_user(request_input(), 'self', $_FILES['cr_document'] ?? null);

login_user($user);
lang_set(lang_from_preference($user['preferred_language']));

json_ok(['redirect' => home_for_role($user['role']), 'user' => ['name' => $user['full_name'], 'role' => $user['role']]], 201);
