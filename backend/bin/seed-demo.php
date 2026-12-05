<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../includes/init.php';

function seed_user(string $role, string $mobile, string $nationalId, string $name): int
{
    $existing = db_value('SELECT user_id FROM "USER" WHERE mobile_number = ?', [$mobile]);
    if ($existing !== null) {
        echo "Exists:  $name ($mobile)\n";
        return (int) $existing;
    }

    $password = bin2hex(random_bytes(6));
    $user = register_user([
        'role' => $role,
        'full_name' => $name,
        'national_id' => $nationalId,
        'mobile' => $mobile,
        'password' => $password,
    ], 'admin');
    log_admin(null, 'user_created', $user['user_id'], null, $role);

    echo str_pad("Created: $name", 30) . "mobile $mobile   password $password\n";
    return $user['user_id'];
}

db_transaction(function () {
    seed_user('admin', '0500000009', '1000000009', 'Demo Admin');
    seed_user('case_officer', '0500000008', '1000000008', 'Demo Officer');
    seed_user('shop_owner', '0551234567', '1000000007', 'Test Shopper');
    $ownerId = seed_user('registered_user', '0500000001', '1000000001', 'Demo Owner');

    $regionId = (int) db_value('SELECT region_id FROM REGION ORDER BY region_id FETCH FIRST 1 ROW ONLY');

    $devices = [
        ['356789104523871', 'Phone', 'Apple', 'iPhone 13 Pro', 'stolen', 'Under Investigation'],
        ['C02XK1ZJH7', 'Laptop', 'Apple', 'MacBook Air', 'clear', null],
        ['R58N91TQ2LM', 'Tablet', 'Samsung', 'Galaxy Tab S8', 'flagged', 'Assigned'],
    ];

    foreach ($devices as [$serial, $type, $brand, $model, $status, $caseStatus]) {
        $deviceId = db_value('SELECT device_id FROM DEVICE WHERE serial_number = ?', [$serial]);
        if ($deviceId === null) {
            $deviceId = db_insert(
                'INSERT INTO DEVICE (user_id, device_type, brand, model, serial_number, status) VALUES (?, ?, ?, ?, ?, ?)',
                'device_id',
                [$ownerId, $type, $brand, $model, $serial, $status]
            );
            echo "Added device $serial ($status)\n";
        }

        if ($caseStatus === null || db_value('SELECT 1 FROM THEFT_REPORT WHERE device_id = ?', [$deviceId]) !== null) {
            continue;
        }
        $reportId = db_insert(
            'INSERT INTO THEFT_REPORT (report_code, device_id, reporter_user_id, region_id, theft_date, case_status)
             VALUES (?, ?, ?, ?, TRUNC(CURRENT_DATE) - 3, ?)',
            'report_id',
            ['TMP-' . bin2hex(random_bytes(6)), (int) $deviceId, $ownerId, $regionId, $caseStatus]
        );
        $code = '#TR-' . (1000 + $reportId);
        db_execute('UPDATE THEFT_REPORT SET report_code = ? WHERE report_id = ?', [$code, $reportId]);
        log_case($reportId, (int) $deviceId, $ownerId, 'report_filed', null, $caseStatus);
        echo "Added theft report $code\n";
    }
});

echo "Demo data ready.\n";
