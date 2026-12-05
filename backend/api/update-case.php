<?php

require __DIR__ . '/../includes/init.php';
require_method('POST');
require_same_origin();
$me = require_api_role(...STAFF_ROLES);

$input = request_input();
$reportId = (int) ($input['report_id'] ?? 0);

$assign = ($input['action'] ?? '') === 'assign';
if ($assign) {
    assign_case($reportId, $me['id']);
} else {
    update_case_status($reportId, (string) ($input['case_status'] ?? ''), $me['id']);
}

dashboard_ok(['report_id' => $reportId], $assign ? 'Case assigned to you.' : 'Case updated.');
