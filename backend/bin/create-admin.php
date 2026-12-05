<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../includes/init.php';

$input = ['role' => 'admin', 'password' => bin2hex(random_bytes(16))];
foreach (['full_name' => 'Full name', 'national_id' => 'National ID or Iqama', 'mobile' => 'Mobile number'] as $field => $prompt) {
    fwrite(STDOUT, $prompt . '> ');
    $line = fgets(STDIN);
    if ($line === false) {
        fwrite(STDERR, "Input ended before all fields were entered.\n");
        exit(1);
    }
    $input[$field] = trim($line);
}

try {
    db_transaction(function () use ($input) {
        $user = register_user($input, 'admin');
        log_admin(null, 'user_created', $user['user_id'], null, 'admin');
    });
} catch (ApiError $error) {
    fwrite(STDERR, implode(PHP_EOL, [$error->getMessage(), ...array_values($error->fields)]) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Admin created. Use the mobile number you entered and this generated password.\n");
fwrite(STDOUT, $input['password'] . PHP_EOL);
