<?php

require __DIR__ . '/../../backend/includes/init.php';

$to = (string) ($_GET['to'] ?? '');
if (in_array($to, SUPPORTED_LANGUAGES, true)) {
    lang_set($to);
    $user = current_user();
    if ($user !== null) {
        db_execute('UPDATE "USER" SET preferred_language = ? WHERE user_id = ?', [lang_to_preference($to), $user['id']]);
    }
}

$back = (string) ($_GET['back'] ?? url('/'));
if (!str_starts_with($back, '/') || str_starts_with($back, '//') || str_contains($back, '\\')
    || preg_match('/[\x00-\x20\x7F]/', $back) === 1) {
    $back = url('/');
}
redirect($back);
