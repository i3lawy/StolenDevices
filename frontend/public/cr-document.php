<?php

require __DIR__ . '/../../backend/includes/init.php';

$me = require_page_role(...OWNER_ROLES, ...STAFF_ROLES);

$doc = cr_document_for((int) ($_GET['user'] ?? 0), $me);
if ($doc === null) {
    show_not_found();
}

send_upload($doc, 'commercial-registration');
