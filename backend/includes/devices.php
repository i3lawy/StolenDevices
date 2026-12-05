<?php

declare(strict_types=1);

const DEVICE_TYPES = ['Phone', 'Tablet', 'Laptop'];
const DEVICE_STATUSES = ['clear', 'stolen', 'flagged'];

function devices_for_owner(int $userId): array
{
    return db_fetch_all(
        'SELECT d.device_id, d.device_type, d.brand, d.model, d.serial_number, d.status, d.registered_at,
                CASE WHEN d.purchase_receipt IS NOT NULL THEN 1 ELSE 0 END AS has_receipt,
                (SELECT r.report_code FROM THEFT_REPORT r
                 WHERE r.device_id = d.device_id AND r.case_status NOT IN (?, ?)
                 ORDER BY r.created_at DESC, r.report_id DESC FETCH FIRST 1 ROW ONLY) AS open_report
         FROM DEVICE d
         WHERE d.user_id = ?
         ORDER BY d.registered_at DESC, d.device_id DESC',
        [...CLOSED_STATUSES, $userId]
    );
}

function register_device(int $userId, array $input, ?array $file): int
{
    $type = (string) ($input['device_type'] ?? '');
    $brand = trim((string) ($input['brand'] ?? ''));
    $model = trim((string) ($input['model'] ?? ''));
    $serial = normalize_serial((string) ($input['serial_number'] ?? ''));

    $errors = [];
    if (!in_array($type, DEVICE_TYPES, true)) {
        $errors['device_type'] = t('Choose phone, tablet or laptop.');
    }
    if ($brand === '' || mb_strlen($brand) > 80) {
        $errors['brand'] = t('Enter the brand, e.g. Apple or Samsung.');
    }
    if ($model === '' || mb_strlen($model) > 100) {
        $errors['model'] = t('Enter the model, e.g. iPhone 13 Pro.');
    }
    if (!is_valid_serial($serial)) {
        $errors['serial_number'] = t('Enter 8–20 letters or digits.');
    }
    $fileError = upload_error($file, t('Attach the purchase receipt (PDF or JPG).'));
    if ($fileError !== null) {
        $errors['receipt'] = $fileError;
    }

    if (!empty($errors)) {
        throw new ApiError(t('Check the highlighted fields.'), 422, $errors);
    }

    $receipt = upload_value($file);

    try {
        return db_insert(
            'INSERT INTO DEVICE (user_id, device_type, brand, model, serial_number, purchase_receipt, purchase_receipt_mime)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'device_id',
            [$userId, $type, $brand, $model, $serial, $receipt['content'], $receipt['mime']]
        );
    } catch (OracleError $error) {
        if ($error->getCode() === 1) {
            throw new ApiError(t('Check the highlighted fields.'), 409, [
                'serial_number' => t('This serial is already registered.'),
            ]);
        }
        throw $error;
    }
}

function receipt_for(int $deviceId, array $user): ?array
{
    return db_fetch(
        'SELECT purchase_receipt AS content, purchase_receipt_mime AS mime FROM DEVICE
         WHERE device_id = ? AND purchase_receipt IS NOT NULL AND (user_id = ? OR ? = 1)',
        [$deviceId, $user['id'], (int) is_staff($user)]
    );
}
