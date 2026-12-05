<?php

require __DIR__ . '/../../../backend/includes/init.php';

$me = require_page_role(...STAFF_ROLES);
$isAdmin = $me['role'] === 'admin';

$tabs = $isAdmin ? ['cases', 'checks', 'admin'] : ['cases', 'checks'];
$view = in_array($_GET['view'] ?? '', $tabs, true) ? $_GET['view'] : 'cases';

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'result' => (string) ($_GET['result'] ?? ''),
    'action' => (string) ($_GET['action'] ?? ''),
    'from' => (string) ($_GET['from'] ?? ''),
    'to' => (string) ($_GET['to'] ?? ''),
    'who' => (string) ($_GET['who'] ?? ''),
];

$checkRows = [];
$activity = [];
$adminActivity = [];
if ($view === 'checks') {
    $checkRows = serial_checks($filters);
    $shownCount = count($checkRows);
    $cardTitle = t('Serial checks');
    $searchPlaceholder = t('Serial');
} elseif ($view === 'admin') {
    $adminActivity = admin_activity($filters);
    $shownCount = count($adminActivity);
    $cardTitle = t('Admin activity');
    $searchPlaceholder = t('Name or mobile number');
} else {
    $activity = case_activity($filters);
    $shownCount = count($activity);
    $cardTitle = t('Case activity');
    $searchPlaceholder = t('Report code or serial');
}

$today = checks_today();
$caseChangesToday = (int) db_value('SELECT COUNT(*) FROM CASE_ACTIVITY_LOG WHERE created_at >= TRUNC(CURRENT_DATE)');

function audit_tab_link(string $tab, array $filters): string
{
    $query = ['view' => $tab] + array_filter(['from' => $filters['from'], 'to' => $filters['to']]);
    return url('/officer/audit.php?' . http_build_query($query) . '#log');
}

function platform_name(?string $agent): string
{
    $agent = (string) $agent;
    if (str_contains($agent, 'iPhone') || str_contains($agent, 'iPad')) return 'iOS';
    if (str_contains($agent, 'Android')) return 'Android';
    if (str_contains($agent, 'Windows')) return 'Windows';
    if (str_contains($agent, 'Mac OS')) return 'macOS';
    if (str_contains($agent, 'curl')) return 'curl';
    if ($agent === '') return '—';
    return t('Other');
}

$adminActionOptions = [
    '' => 'Any change', 'user_role' => 'Role changes', 'user_status' => 'Status changes', 'user_created' => 'Accounts created',
    'invite_created' => 'Invites created', 'invite_revoked' => 'Invites revoked', 'invite_used' => 'Invites used',
    'reset_link_created' => 'Reset links created', 'password_reset' => 'Passwords reset',
];
$resultOptions = ['' => 'Any result', 'stolen' => 'Stolen', 'flagged' => 'Flagged', 'clear' => 'Clear', 'not_found' => 'Not found'];

$pageTitle = t('Audit log') . ' — CheckSerialNum';
$pageStyles = ['/css/dashboard.css'];
$pageScripts = ['/js/api.js', '/js/dashboard.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Audit log">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="dash-head">
      <div>
        <span class="tag"><?= e(role_label($me['role'])) ?></span>
        <h1 class="dash-title"><?= e(t('Audit log')) ?> <span class="muted"><?= e(t('of case changes and serial checks.')) ?></span></h1>
      </div>
      <a class="btn btn--light" href="<?= e(url('/officer/')) ?>"><?= e(t('Back to case queue')) ?></a>
    </div>

    <div class="stats">
      <a class="stat stat--link" href="<?= e(audit_tab_link('cases', $filters)) ?>"><div class="stat__value"><?= $caseChangesToday ?></div><div class="stat__label"><?= e(t('Case changes today')) ?></div></a>
      <a class="stat stat--link" href="<?= e(audit_tab_link('checks', $filters)) ?>"><div class="stat__value"><?= $today['total'] ?></div><div class="stat__label"><?= e(t('Serial checks today')) ?></div></a>
      <div class="stat<?= $today['hits'] > 0 ? ' stat--alert' : '' ?>"><div class="stat__value"><?= $today['hits'] ?></div><div class="stat__label"><?= e(t('Stolen or flagged results today')) ?></div></div>
    </div>
  </section>

  <section class="panel panel--content">
    <div class="card" id="log">
      <div class="card__head">
        <h2 class="card__title"><?= e($cardTitle) ?></h2>
        <span class="card__count"><?= e(t('{n} shown', ['n' => $shownCount])) ?></span>
      </div>

      <nav class="tabs" aria-label="<?= e(t('Audit log')) ?>">
        <a href="<?= e(audit_tab_link('cases', $filters)) ?>"<?= $view === 'cases' ? ' aria-current="page"' : '' ?>><?= e(t('Case activity')) ?></a>
        <a href="<?= e(audit_tab_link('checks', $filters)) ?>"<?= $view === 'checks' ? ' aria-current="page"' : '' ?>><?= e(t('Serial checks')) ?></a>
<?php if ($isAdmin): ?>
        <a href="<?= e(audit_tab_link('admin', $filters)) ?>"<?= $view === 'admin' ? ' aria-current="page"' : '' ?>><?= e(t('Admin activity')) ?></a>
<?php endif; ?>
      </nav>

      <form class="filters" method="get" action="<?= e(url('/officer/audit.php#log')) ?>" role="search">
        <input type="hidden" name="view" value="<?= e($view) ?>">
        <input class="field__input field__input--grow" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e($searchPlaceholder) ?>" aria-label="<?= e(t('Search')) ?>" dir="auto">
<?php if ($view === 'admin'): ?>
        <select class="field__input" name="action" aria-label="<?= e(t('Change')) ?>"><?= options($adminActionOptions, $filters['action']) ?></select>
<?php endif; ?>
<?php if ($view === 'checks'): ?>
        <select class="field__input" name="result" aria-label="<?= e(t('Result')) ?>"><?= options($resultOptions, $filters['result']) ?></select>
        <select class="field__input" name="who" aria-label="<?= e(t('Checked by')) ?>"><?= options(['' => 'Anyone', 'guest' => 'Guests', 'user' => 'Signed-in users'], $filters['who']) ?></select>
<?php endif; ?>
        <input class="field__input" type="date" name="from" value="<?= e($filters['from']) ?>" max="<?= date('Y-m-d') ?>" aria-label="<?= e(t('From')) ?>" title="<?= e(t('From')) ?>">
        <input class="field__input" type="date" name="to" value="<?= e($filters['to']) ?>" max="<?= date('Y-m-d') ?>" aria-label="<?= e(t('To')) ?>" title="<?= e(t('To')) ?>">
        <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Filter')) ?></button>
      </form>

<?php if ($view === 'cases'): ?>
<?php
$showReport = true;
require FRONTEND_ROOT . '/templates/case_activity_table.php';
?>
      <p class="card__note"><?= e(t('Every report filed, case assignment, case status change and device blacklist change, with who made it. Latest 100 shown.')) ?></p>
<?php elseif ($view === 'admin'): ?>
<?php require FRONTEND_ROOT . '/templates/admin_activity_table.php'; ?>
      <p class="card__note"><?= e(t('Role and status changes, accounts created by admins, staff invites and password reset links, with who made them. Latest 100 shown.')) ?></p>
<?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Time')) ?></th><th><?= e(t('Serial')) ?></th><th><?= e(t('Result')) ?></th>
            <th><?= e(t('Device')) ?></th><th><?= e(t('Checked by')) ?></th><th><?= e(t('IP address')) ?></th><th><?= e(t('Platform')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($checkRows)): ?>
            <tr><td class="table__empty" colspan="7"><?= e(t('No checks match these filters.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($checkRows as $l): ?>
            <tr>
              <td class="mono" dir="ltr"><?= show_time($l['checked_at']) ?></td>
              <td class="mono" dir="ltr"><a href="<?= e(url('/officer/audit.php?view=checks&q=')) ?><?= e(rawurlencode($l['serial_entered'])) ?>#log"><?= e($l['serial_entered']) ?></a></td>
              <td><?= chip($l['result_returned']) ?></td>
              <td><?= e($l['model'] ?? '—') ?></td>
              <td>
<?php if ($l['user_name'] !== null): ?>
                <?= e($l['user_name']) ?><span class="table__sub"><?= e(role_label($l['user_role'])) ?> · <span dir="ltr"><?= e($l['user_mobile']) ?></span></span>
<?php else: ?>
                <span class="muted"><?= e(t('Guest')) ?></span>
<?php endif; ?>
              </td>
              <td class="mono" dir="ltr"><?= e($l['ip_address']) ?></td>
              <td title="<?= e($l['user_agent'] ?? '') ?>"><?= e(platform_name($l['user_agent'])) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="card__note"><?= e(t('Shows the latest 200 checks that match. Tap a serial to see every check of it.')) ?></p>
<?php endif; ?>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
