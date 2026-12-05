<?php

require __DIR__ . '/../../backend/includes/init.php';

$me = require_page_role(...OWNER_ROLES);

$devices = devices_for_owner($me['id']);
$reports = reports_for_reporter($me['id']);
$regionOptions = regions();

$reportable = [];
$counts = ['clear' => 0, 'stolen' => 0, 'flagged' => 0];
foreach ($devices as $device) {
    $counts[$device['status']]++;
    if ($device['open_report'] === null) {
        $reportable[] = $device;
    }
}
$blacklistedCount = $counts['stolen'] + $counts['flagged'];

$openReports = 0;
foreach ($reports as $report) {
    if (!in_array($report['case_status'], CLOSED_STATUSES, true)) {
        $openReports++;
    }
}

$pageTitle = t('Your devices') . ' — CheckSerialNum';
$pageStyles = ['/css/dashboard.css'];
$pageScripts = ['/js/api.js', '/js/dashboard.js', '/js/doc-viewer.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Owner dashboard">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="dash-head">
      <div>
        <span class="tag"><?= e(role_label($me['role'])) ?></span>
        <h1 class="dash-title"><?= e(t('Your devices')) ?> <span class="muted"><?= e(t('and theft reports.')) ?></span></h1>
      </div>
    </div>

    <div class="stats">
      <div class="stat"><div class="stat__value"><?= count($devices) ?></div><div class="stat__label"><?= e(t('Registered devices')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $counts['clear'] ?></div><div class="stat__label"><?= e(t('Clear')) ?></div></div>
      <div class="stat<?= $blacklistedCount > 0 ? ' stat--alert' : '' ?>"><div class="stat__value"><?= $blacklistedCount ?></div><div class="stat__label"><?= e(t('Stolen or flagged')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $openReports ?></div><div class="stat__label"><?= e(t('Open theft reports')) ?></div></div>
    </div>
  </section>

  <section class="panel panel--content">
    <div class="card">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Your devices')) ?></h2>
        <span class="card__count"><?= e(t('{n} total', ['n' => count($devices)])) ?></span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Device')) ?></th><th><?= e(t('Serial')) ?></th><th><?= e(t('Status')) ?></th>
            <th><?= e(t('Open report')) ?></th><th><?= e(t('Registered')) ?></th><th><?= e(t('Receipt')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($devices)): ?>
            <tr><td class="table__empty" colspan="6"><?= e(t('No devices yet. Register your first one below.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($devices as $d): ?>
            <tr>
              <td><?= e($d['model']) ?><span class="table__sub"><?= e($d['brand']) ?> · <?= e(t($d['device_type'])) ?></span></td>
              <td class="mono" dir="ltr"><?= e($d['serial_number']) ?></td>
              <td><?= chip($d['status']) ?></td>
              <td class="mono" dir="ltr"><?= e($d['open_report'] ?? '—') ?></td>
              <td><?= show_date($d['registered_at']) ?></td>
              <td>
<?php if ($d['has_receipt']): ?>
                <a href="<?= e(url('/receipt.php?device=')) ?><?= (int) $d['device_id'] ?>" target="_blank" rel="noopener" data-doc-viewer="<?= e(t('Purchase receipt') . ' · ' . $d['model']) ?>"><?= e(t('View')) ?></a>
<?php else: ?>
                —
<?php endif; ?>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="dash-grid">
      <div class="card" id="register-device">
        <h2 class="card__title"><?= e(t('Register a device')) ?></h2>
        <p class="card__lede"><?= e(t('Add a phone, tablet or laptop with its purchase receipt.')) ?></p>
        <form class="form" data-endpoint="register-device" enctype="multipart/form-data" novalidate>
          <div class="field-row">
            <div class="field">
              <label class="field__label" for="device-type"><?= e(t('Type')) ?></label>
              <select class="field__input" id="device-type" name="device_type">
                <?= options(array_combine(DEVICE_TYPES, DEVICE_TYPES), 'Phone') ?>
              </select>
            </div>
            <div class="field">
              <label class="field__label" for="device-brand"><?= e(t('Brand')) ?></label>
              <input class="field__input" id="device-brand" name="brand" maxlength="80" placeholder="Apple">
            </div>
          </div>
          <div class="field">
            <label class="field__label" for="device-model"><?= e(t('Model')) ?></label>
            <input class="field__input" id="device-model" name="model" maxlength="100" placeholder="iPhone 13 Pro">
          </div>
          <div class="field">
            <label class="field__label" for="device-serial"><?= e(t('Serial number or IMEI')) ?></label>
            <input class="field__input field__input--mono" id="device-serial" name="serial_number" dir="auto" autocomplete="off" spellcheck="false" maxlength="40">
          </div>
          <div class="field">
            <label class="field__label" for="device-receipt"><?= e(t('Purchase receipt')) ?></label>
            <input class="field__input" id="device-receipt" name="receipt" type="file" accept="application/pdf,image/jpeg">
            <span class="field__hint"><?= e(t('PDF or JPG, up to 5 MB.')) ?></span>
          </div>
          <div class="form__error" role="alert" hidden></div>
          <button class="btn btn--dark btn--block" type="submit"><?= e(t('Register device')) ?></button>
        </form>
      </div>

      <div class="card" id="report-stolen">
        <h2 class="card__title"><?= e(t('Report a device stolen')) ?></h2>
        <p class="card__lede"><?= e(t('The serial shows as under review on every lookup as soon as you file, and as stolen once a case officer takes the case.')) ?></p>
<?php if (empty($reportable)): ?>
        <p class="card__note"><?= e(empty($devices)
            ? t('Register a device first, then you can report it here.')
            : t('All your devices already have an open theft report. A case officer will update it.')) ?></p>
<?php else: ?>
        <form class="form" data-endpoint="create-report"
              data-confirm="<?= e(t('File a theft report? The device will show as stolen to anyone who checks it.')) ?>"
              data-confirm-label="<?= e(t('File report')) ?>" novalidate>
          <div class="field">
            <label class="field__label" for="report-device"><?= e(t('Device')) ?></label>
            <select class="field__input" id="report-device" name="device_id">
<?php foreach ($reportable as $d): ?>
              <option value="<?= (int) $d['device_id'] ?>"><?= e($d['model'] . ' · ' . $d['serial_number']) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="field-row">
            <div class="field">
              <label class="field__label" for="report-region"><?= e(t('Region')) ?></label>
              <select class="field__input" id="report-region" name="region_id">
                <?= options($regionOptions, null) ?>
              </select>
            </div>
            <div class="field">
              <label class="field__label" for="report-date"><?= e(t('Date stolen')) ?></label>
              <input class="field__input" id="report-date" name="theft_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
            </div>
          </div>
          <div class="field">
            <label class="field__label" for="report-details"><?= e(t('What happened (optional)')) ?></label>
            <textarea class="field__input" id="report-details" name="additional_details" maxlength="2000"></textarea>
          </div>
          <div class="form__error" role="alert" hidden></div>
          <button class="btn btn--dark btn--block" type="submit"><?= e(t('File theft report')) ?></button>
        </form>
<?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Your theft reports')) ?></h2>
        <span class="card__count"><?= e(t('{n} total', ['n' => count($reports)])) ?></span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Report')) ?></th><th><?= e(t('Device')) ?></th><th><?= e(t('Region')) ?></th>
            <th><?= e(t('Date stolen')) ?></th><th><?= e(t('Case status')) ?></th><th><?= e(t('Filed')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($reports)): ?>
            <tr><td class="table__empty" colspan="6"><?= e(t('No theft reports.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($reports as $r): ?>
            <tr>
              <td class="mono" dir="ltr"><?= e($r['report_code']) ?></td>
              <td><?= e($r['model']) ?><span class="table__sub mono" dir="ltr"><?= e($r['serial_number']) ?></span></td>
              <td><?= e(t($r['region_name'])) ?></td>
              <td><?= show_date($r['theft_date']) ?></td>
              <td><?= case_chip($r['case_status']) ?></td>
              <td><?= show_date($r['created_at']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
