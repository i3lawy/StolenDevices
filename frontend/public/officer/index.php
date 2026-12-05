<?php

require __DIR__ . '/../../../backend/includes/init.php';

$me = require_page_role(...STAFF_ROLES);

$month = parse_month((string) ($_GET['month'] ?? ''));
$filters = [
    'status' => (string) ($_GET['status'] ?? 'open'),
    'region' => (int) ($_GET['region'] ?? 0),
    'assigned' => (string) ($_GET['assigned'] ?? ''),
    'q' => trim((string) ($_GET['q'] ?? '')),
    'month' => $month !== null ? $month->format('Y-m') : '',
];
$exportLink = url('/api/export-reports.php?' . http_build_query($filters));

$counts = case_counts($me['id']);
$checksToday = checks_today();
$queue = case_queue($filters, $me['id']);
$blacklistQuery = trim((string) ($_GET['bq'] ?? ''));
$blacklistRows = blacklist($blacklistQuery, 50);
$regionOptions = regions();

$caseOptions = array_combine(CASE_STATUSES, CASE_STATUSES);
$statusOptions = ['open' => 'Open cases', 'all' => 'All cases'] + $caseOptions;

$pageTitle = t('Case queue') . ' — CheckSerialNum';
$pageStyles = ['/css/dashboard.css'];
$pageScripts = ['/js/api.js', '/js/dashboard.js', '/js/doc-viewer.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Officer dashboard">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="dash-head">
      <div>
        <span class="tag"><?= e(role_label($me['role'])) ?></span>
        <h1 class="dash-title"><?= e(t('Case queue')) ?> <span class="muted"><?= e(t('and device blacklist.')) ?></span></h1>
      </div>
      <a class="btn btn--light" href="<?= e(url('/officer/audit.php')) ?>"><?= e(t('Audit log')) ?></a>
    </div>

    <div class="stats">
      <a class="stat stat--link" href="<?= e(url('/officer/audit.php?view=checks')) ?>"><div class="stat__value"><?= $checksToday['total'] ?></div><div class="stat__label"><?= e(t('Serial checks today')) ?></div></a>
      <div class="stat"><div class="stat__value"><?= $counts['open'] ?></div><div class="stat__label"><?= e(t('Open cases')) ?></div></div>
      <div class="stat<?= $counts['unassigned'] > 0 ? ' stat--alert' : '' ?>"><div class="stat__value"><?= $counts['unassigned'] ?></div><div class="stat__label"><?= e(t('Unassigned')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $counts['mine'] ?></div><div class="stat__label"><?= e(t('Assigned to me')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $counts['awaiting'] ?></div><div class="stat__label"><?= e(t('Awaiting evidence')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $counts['recovered_30d'] ?></div><div class="stat__label"><?= e(t('Recovered, last 30 days')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $counts['blacklisted'] ?></div><div class="stat__label"><?= e(t('Blacklisted devices')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $counts['hits_24h'] ?></div><div class="stat__label"><?= e(t('Stolen or flagged lookups, 24 h')) ?></div></div>
    </div>
  </section>

  <section class="panel panel--content">
    <div class="card" id="queue">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Theft reports')) ?></h2>
        <span class="card__count"><?= e(t('{n} shown', ['n' => count($queue)])) ?></span>
      </div>

      <form class="filters" method="get" action="<?= e(url('/officer/#queue')) ?>" role="search">
        <input class="field__input field__input--grow" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('Report code or serial')) ?>" aria-label="<?= e(t('Report code or serial')) ?>" dir="auto">
        <select class="field__input" name="status" aria-label="<?= e(t('Case status')) ?>"><?= options($statusOptions, $filters['status']) ?></select>
        <select class="field__input" name="region" aria-label="<?= e(t('Region')) ?>"><?= options([0 => 'All regions'] + $regionOptions, $filters['region']) ?></select>
        <select class="field__input" name="assigned" aria-label="<?= e(t('Officer')) ?>"><?= options(['' => 'Any officer', 'me' => 'Assigned to me', 'none' => 'Unassigned'], $filters['assigned']) ?></select>
        <input class="field__input" type="month" name="month" value="<?= e($filters['month']) ?>" max="<?= date('Y-m') ?>" aria-label="<?= e(t('Month filed')) ?>" title="<?= e(t('Month filed')) ?>">
        <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Filter')) ?></button>
        <a class="btn btn--ghost btn--sm" href="<?= e($exportLink) ?>" download><?= e(t('Download CSV')) ?></a>
      </form>

      <form class="filters filters--quiet" method="get" action="<?= e(url('/api/export-reports.php')) ?>">
        <span class="field__hint"><?= e(t('Monthly report: every case filed in a month, any status.')) ?></span>
        <input type="hidden" name="status" value="all">
        <input class="field__input" type="month" name="month" value="<?= date('Y-m') ?>" max="<?= date('Y-m') ?>" required aria-label="<?= e(t('Month')) ?>">
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('Download month')) ?></button>
      </form>

      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Report')) ?></th><th><?= e(t('Device')) ?></th><th><?= e(t('Reporter')) ?></th>
            <th><?= e(t('Region')) ?></th><th><?= e(t('Date stolen')) ?></th><th><?= e(t('Officer')) ?></th><th><?= e(t('Case status')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($queue)): ?>
            <tr><td class="table__empty" colspan="7"><?= e(t('No reports match these filters.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($queue as $r): ?>
<?php $caseLink = url('/officer/case.php?id=' . (int) $r['report_id']); ?>
            <tr>
              <td>
                <a class="mono" dir="ltr" href="<?= e($caseLink) ?>"><?= e($r['report_code']) ?></a>
                <span class="table__sub"><?= e(t('Filed')) ?> <?= show_date($r['created_at']) ?></span>
                <span class="table__sub"><a href="<?= e($caseLink) ?>"><?= e(t('Open case')) ?></a></span>
              </td>
              <td>
                <?= e($r['model']) ?> <?= chip($r['device_status']) ?>
                <span class="table__sub mono" dir="ltr"><?= e($r['serial_number']) ?></span>
<?php if ($r['has_receipt']): ?>
                <span class="table__sub"><a href="<?= e(url('/receipt.php?device=')) ?><?= (int) $r['device_id'] ?>" target="_blank" rel="noopener" data-doc-viewer="<?= e(t('Purchase receipt') . ' · ' . $r['model']) ?>"><?= e(t('Receipt')) ?></a></span>
<?php endif; ?>
              </td>
              <td><?= e($r['reporter_name']) ?><span class="table__sub mono" dir="ltr"><?= e($r['reporter_mobile']) ?></span></td>
              <td><?= e(t($r['region_name'])) ?></td>
              <td><?= show_date($r['theft_date']) ?></td>
              <td>
<?php if ($r['officer_name'] !== null): ?>
                <?= e($r['officer_name']) ?>
<?php else: ?>
                <form class="row-form" data-endpoint="update-case">
                  <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                  <input type="hidden" name="action" value="assign">
                  <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('Assign to me')) ?></button>
                </form>
<?php endif; ?>
              </td>
              <td>
                <form class="row-form" data-endpoint="update-case">
                  <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                  <select class="field__input" name="case_status" aria-label="<?= e(t('Case status for {code}', ['code' => $r['report_code']])) ?>"><?= options($caseOptions, $r['case_status']) ?></select>
                  <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Save')) ?></button>
                </form>
              </td>
            </tr>
<?php if ($r['additional_details'] !== null): ?>
            <tr><td colspan="7"><span class="table__sub"><?= e(t('Details')) ?>: <?= e($r['additional_details']) ?></span></td></tr>
<?php endif; ?>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="card__note"><?= e(t('Recovered clears the device. Flagged - Closed keeps it on the blacklist. Any open status marks it stolen.')) ?></p>
    </div>

    <div class="card" id="blacklist">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Device blacklist')) ?></h2>
        <span class="card__count"><?= e(t('{n} shown', ['n' => count($blacklistRows)])) ?></span>
      </div>

      <form class="filters" method="get" action="<?= e(url('/officer/#blacklist')) ?>" role="search">
<?php foreach ($filters as $key => $value): ?>
        <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
<?php endforeach; ?>
        <input class="field__input field__input--grow" name="bq" value="<?= e($blacklistQuery) ?>" placeholder="<?= e(t('Serial')) ?>" aria-label="<?= e(t('Search blacklist by serial')) ?>" dir="auto">
        <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Search')) ?></button>
      </form>

      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Serial')) ?></th><th><?= e(t('Device')) ?></th><th><?= e(t('Owner')) ?></th>
            <th><?= e(t('Last report')) ?></th><th><?= e(t('Updated')) ?></th><th><?= e(t('Status')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($blacklistRows)): ?>
            <tr><td class="table__empty" colspan="6"><?= e(t('No blacklisted devices.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($blacklistRows as $d): ?>
            <tr>
              <td class="mono" dir="ltr"><?= e($d['serial_number']) ?></td>
              <td><?= e($d['model']) ?><span class="table__sub"><?= e($d['brand']) ?> · <?= e(t($d['device_type'])) ?></span></td>
              <td><?= e($d['owner_name']) ?></td>
              <td class="mono" dir="ltr"><?= e($d['last_report'] ?? '—') ?></td>
              <td><?= show_date($d['updated_at']) ?></td>
              <td>
                <form class="row-form" data-endpoint="blacklist">
                  <input type="hidden" name="device_id" value="<?= (int) $d['device_id'] ?>">
                  <select class="field__input" name="status" aria-label="<?= e(t('Status for {serial}', ['serial' => $d['serial_number']])) ?>"><?= options(['stolen' => 'Stolen', 'flagged' => 'Flagged', 'clear' => 'Clear'], $d['status']) ?></select>
                  <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Save')) ?></button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
