<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();

if (current_user() !== null) {
    throw new ApiError(t('Sign out before using an invite link.'), 409);
}

$input = request_input();
$user = accept_invite((string) ($input['token'] ?? ''), $input);

login_user($user);
lang_set(lang_from_preference($user['preferred_language']));

json_ok(['redirect' => home_for_role($user['role'])], 201);
