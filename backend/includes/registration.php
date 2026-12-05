<?php

declare(strict_types=1);

const LANGUAGE_PREFERENCES = ['English', 'Arabic'];

function hash_national_id(string $nationalId): string
{
    return hash_hmac('sha256', $nationalId, APP_KEY);
}

function register_user(array $input, string $source = 'self', ?array $crFile = null): array
{
    $name = trim((string) ($input['full_name'] ?? ''));
    $nationalId = only_digits_and_letters((string) ($input['national_id'] ?? ''));
    $mobile = only_digits_and_letters((string) ($input['mobile'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $role = (string) ($input['role'] ?? 'registered_user');
    $language = (string) ($input['preferred_language'] ?? 'English');

    $errors = [];
    if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
        $errors['full_name'] = t('Enter your full name.');
    }
    if (!preg_match('/^[12][0-9]{9}$/', $nationalId)) {
        $errors['national_id'] = t('National ID or Iqama is 10 digits starting with 1 or 2.');
    }
    if (!preg_match('/^05[0-9]{8}$/', $mobile)) {
        $errors['mobile'] = t('Enter a mobile number like 05XXXXXXXX.');
    }
    if (strlen($password) < 8) {
        $errors['password'] = t('Use at least 8 characters.');
    } elseif (strlen($password) > 72) {
        $errors['password'] = t('Use 72 characters or fewer.');
    }

    if ($source !== 'admin' && !filter_var($input['terms'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        $errors['terms'] = t('Agree to the Terms and Privacy notice to continue.');
    }

    if ($source === 'admin') {
        $allowedRoles = ALL_ROLES;
    } elseif ($source === 'invite') {
        $allowedRoles = STAFF_ROLES;
    } else {
        $allowedRoles = OWNER_ROLES;
    }
    if (!in_array($role, $allowedRoles, true)) {
        throw new ApiError($source === 'self' ? t('Choose device owner or shop owner.') : t('Choose a role.'), 422);
    }
    if (!in_array($language, LANGUAGE_PREFERENCES, true)) {
        $language = 'English';
    }

    $hasCrFile = $crFile !== null && ($crFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($role === 'shop_owner' && ($source === 'self' || $hasCrFile)) {
        $crError = upload_error($crFile, t('Attach your Commercial Registration (CR) document.'));
        if ($crError !== null) {
            $errors['cr_document'] = $crError;
        }
    }

    if (!empty($errors)) {
        throw new ApiError(t('Check the highlighted fields.'), 422, $errors);
    }

    $document = ($role === 'shop_owner' && $hasCrFile) ? upload_value($crFile) : null;

    try {
        $id = db_insert(
            'INSERT INTO "USER"
                (full_name, national_id, mobile_number, password_hash, preferred_language, role, cr_document, cr_document_mime)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'user_id',
            [$name, hash_national_id($nationalId), $mobile, password_hash($password, PASSWORD_BCRYPT),
                $language, $role, $document['content'] ?? null, $document['mime'] ?? null]
        );
    } catch (OracleError $error) {
        if ($error->getCode() === 1) {
            throw new ApiError(t('This National ID or mobile number is already registered.'), 409);
        }
        throw $error;
    }

    return ['user_id' => $id, 'full_name' => $name, 'role' => $role, 'preferred_language' => $language];
}
