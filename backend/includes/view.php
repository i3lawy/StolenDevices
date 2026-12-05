<?php

declare(strict_types=1);

function chip(string $status): string
{
    $label = t(ucfirst(str_replace('_', ' ', $status)));
    return '<span class="chip chip--' . e($status) . '">' . e($label) . '</span>';
}

function case_chip(string $caseStatus): string
{
    if ($caseStatus === 'Recovered') {
        $tone = 'recovered';
    } elseif (in_array($caseStatus, CLOSED_STATUSES, true)) {
        $tone = 'closed';
    } else {
        $tone = 'open';
    }
    return '<span class="chip chip--' . $tone . '">' . e(t($caseStatus)) . '</span>';
}

function show_date(?string $value): string
{
    return $value === null ? '—' : e(substr($value, 0, 10));
}

function show_time(?string $value): string
{
    return $value === null ? '—' : e(substr($value, 0, 16));
}

function options(array $options, $selected): string
{
    $html = '';
    foreach ($options as $value => $label) {
        $isSelected = $selected !== null && (string) $value === (string) $selected;
        $html .= '<option value="' . e($value) . '"' . ($isSelected ? ' selected' : '') . '>' . e(t($label)) . '</option>';
    }
    return $html;
}

function role_label(string $role): string
{
    $labels = [
        'registered_user' => 'Device owner',
        'shop_owner' => 'Shop owner',
        'case_officer' => 'Case officer',
        'admin' => 'Admin',
    ];
    return t($labels[$role] ?? $role);
}

function describe_case_change(array $a, string $arrow): string
{
    $old = $a['old_value'];
    $new = (string) $a['new_value'];

    switch ($a['action']) {
        case 'report_filed':
            return e(t('Report filed')) . $arrow . case_chip($new);

        case 'case_assigned':
            if ($old !== null) {
                return e(t('Reassigned from {old} to {new}', ['old' => $old, 'new' => $a['new_value'] ?? '—']));
            }
            return e(t('Assigned to {name}', ['name' => $a['new_value'] ?? '—']));

        case 'case_status':
            return e(t('Case status')) . ': ' . ($old !== null ? case_chip($old) . $arrow : '') . case_chip($new);

        case 'device_status':
            return e(t('Device status')) . ': ' . ($old !== null ? chip($old) . $arrow : '') . chip($new);

        default:
            return e($a['action']);
    }
}

function describe_invite_value(?string $value): string
{
    if ($value === null) {
        return '';
    }
    $parts = explode(' · ', $value, 2);
    return role_label($parts[0]) . (isset($parts[1]) ? ' · ' . $parts[1] : '');
}

function account_status_chip(string $status): string
{
    if ($status === 'sign-in lock') {
        return '<span class="chip chip--locked">' . e(t('Sign-in lock')) . '</span>';
    }
    return chip($status);
}

function describe_admin_change(array $a, string $arrow): string
{
    $old = (string) $a['old_value'];
    $new = (string) $a['new_value'];

    switch ($a['action']) {
        case 'user_role':
            return e(t('Role')) . ': ' . e(role_label($old)) . $arrow . '<strong>' . e(role_label($new)) . '</strong>';
        case 'user_status':
            return e(t('Status')) . ': ' . account_status_chip($old) . $arrow . account_status_chip($new);
        case 'user_created':
            return e(t('Account created as {role}', ['role' => role_label($new)]));
        case 'invite_created':
            return e(t('Invite created')) . ': ' . e(describe_invite_value($a['new_value']));
        case 'invite_revoked':
            return e(t('Invite revoked')) . ($a['old_value'] !== null ? ': ' . e(describe_invite_value($a['old_value'])) : '');
        case 'invite_used':
            return e(t('Joined through an invite as {role}', ['role' => role_label($new)]));
        case 'reset_link_created':
            return e(t('Password reset link created'));
        case 'password_reset':
            return e(t('Password changed with a reset link'));
        default:
            return e($a['action']);
    }
}
