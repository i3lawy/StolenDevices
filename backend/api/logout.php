<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();

logout_user();

if (wants_json()) {
    json_ok(['redirect' => url('/')]);
}
redirect(url('/'));
