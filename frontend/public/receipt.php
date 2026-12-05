<?php

require __DIR__ . '/../../backend/includes/init.php';

$me = require_page_role(...OWNER_ROLES, ...STAFF_ROLES);

$receipt = receipt_for((int) ($_GET['device'] ?? 0), $me);
if ($receipt === null) {
    show_not_found();
}

send_upload($receipt, 'receipt');
