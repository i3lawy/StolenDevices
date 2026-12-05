<?php

require __DIR__ . '/../../../backend/includes/init.php';

$me = require_page_role(...STAFF_ROLES);

$r = find_case((int) ($_GET['id'] ?? 0), $me['id']);
if ($r === null) {
    show_not_found();
}

$checks = serial_checks(['serial' => $r['serial_number']], 50);
$activity = case_activity(['report' => (int) $r['report_id']], 100);
$caseOptions = array_combine(CASE_STATUSES, CASE_STATUSES);
$checksLink = url('/officer/audit.php?view=checks&q=' . rawurlencode($r['serial_number']) . '#log');

$pageTitle = t('Case {code}', ['code' => $r['report_code']]) . ' — CheckSerialNum';
$pageStyles = ['/css/dashboard.css'];
$pageScripts = ['/js/api.js', '/js/dashboard.js', '/js/doc-viewer.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Case">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="dash-head">
      <div>
        <span class="tag"><?= e(role_label($me['role'])) ?></span>
        <h1 class="dash-title"><?= e(t('Case')) ?> <span dir="ltr"><?= e($r['report_code']) ?></span> <?= case_chip($r['case_status']) ?></h1>
      </div>
      <a class="btn btn--light" href="<?= e(url('/officer/#queue')) ?>"><?= e(t('Back to case queue')) ?></a>
    </div>

    <div class="stats">
      <div class="stat"><div class="stat__value stat__value--sm"><?= show_date($r['theft_date']) ?></div><div class="stat__label"><?= e(t('Date stolen')) ?></div></div>
      <div class="stat"><div class="stat__value stat__value--sm"><?= e(t($r['region_name'])) ?></div><div class="stat__label"><?= e(t('Region')) ?></div></div>
      <div class="stat"><div class="stat__value stat__value--sm"><?= e($r['officer_name'] ?? t('Unassigned')) ?></div><div class="stat__label"><?= e(t('Officer')) ?></div></div>
      <div class="stat<?= count($checks) > 0 && $r['device_status'] !== 'clear' ? ' stat--alert' : '' ?>"><div class="stat__value"><?= count($checks) ?></div><div class="stat__label"><?= e(t('Times this serial was checked')) ?></div></div>
    </div>
  </section>

  <section class="panel panel--content">
    <div class="dash-grid">
      <div class="card">
        <h2 class="card__title"><?= e(t('Device')) ?></h2>
        <dl class="facts">
          <div><dt><?= e(t('Model')) ?></dt><dd><?= e($r['model']) ?></dd></div>
          <div><dt><?= e(t('Brand')) ?></dt><dd><?= e($r['brand']) ?> · <?= e(t($r['device_type'])) ?></dd></div>
          <div><dt><?= e(t('Serial')) ?></dt><dd class="mono" dir="ltr"><?= e($r['serial_number']) ?></dd></div>
          <div><dt><?= e(t('Device status')) ?></dt><dd><?= chip($r['device_status']) ?></dd></div>
          <div><dt><?= e(t('Receipt')) ?></dt><dd>
<?php if ($r['has_receipt']): ?>
            <a href="<?= e(url('/receipt.php?device=')) ?><?= (int) $r['device_id'] ?>" target="_blank" rel="noopener" data-doc-viewer="<?= e(t('Purchase receipt') . ' · ' . $r['model']) ?>"><?= e(t('View')) ?></a>
<?php else: ?>
            —
<?php endif; ?>
          </dd></div>
        </dl>
      </div>

      <div class="card">
        <h2 class="card__title"><?= e(t('Report')) ?></h2>
        <dl class="facts">
          <div><dt><?= e(t('Reporter')) ?></dt><dd><?= e($r['reporter_name']) ?></dd></div>
          <div><dt><?= e(t('Mobile number')) ?></dt><dd class="mono" dir="ltr"><?= e($r['reporter_mobile']) ?></dd></div>
          <div><dt><?= e(t('Filed')) ?></dt><dd><?= show_date($r['created_at']) ?></dd></div>
          <div><dt><?= e(t('Updated')) ?></dt><dd><?= show_date($r['updated_at']) ?></dd></div>
          <div><dt><?= e(t('Details')) ?></dt><dd><?= $r['additional_details'] !== null ? nl2br(e($r['additional_details'])) : '—' ?></dd></div>
        </dl>
      </div>

      <div class="card">
        <h2 class="card__title"><?= e(t('Update case')) ?></h2>
        <form class="form" data-endpoint="update-case">
          <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
          <div class="field">
            <label class="field__label" for="case-status"><?= e(t('Case status')) ?></label>
            <select class="field__input" id="case-status" name="case_status"><?= options($caseOptions, $r['case_status']) ?></select>
          </div>
          <div class="form__error" role="alert" hidden></div>
          <button class="btn btn--dark btn--block" type="submit"><?= e(t('Save')) ?></button>
        </form>
<?php if ((int) $r['case_officer_id'] !== $me['id']): ?>
        <form class="form" data-endpoint="update-case">
          <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
          <input type="hidden" name="action" value="assign">
          <button class="btn btn--ghost btn--block" type="submit"><?= e($r['case_officer_id'] === null ? t('Assign to me') : t('Take over this case')) ?></button>
        </form>
<?php endif; ?>
        <p class="card__note"><?= e(t('Recovered clears the device. Flagged - Closed keeps it on the blacklist. Any open status marks it stolen.')) ?></p>
      </div>
    </div>

    <div class="card" id="history">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Case history')) ?></h2>
        <span class="card__count"><?= e(t('{n} total', ['n' => count($activity)])) ?></span>
      </div>
<?php
$showReport = false;
require FRONTEND_ROOT . '/templates/case_activity_table.php';
?>
    </div>

    <div class="card" id="checks">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Who checked this serial')) ?></h2>
        <a class="card__count" href="<?= e($checksLink) ?>"><?= e(t('Open in audit log')) ?></a>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th><?= e(t('Time')) ?></th><th><?= e(t('Result')) ?></th><th><?= e(t('Checked by')) ?></th><th><?= e(t('IP address')) ?></th></tr></thead>
          <tbody>
<?php if (empty($checks)): ?>
            <tr><td class="table__empty" colspan="4"><?= e(t('Nobody has checked this serial yet.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($checks as $l): ?>
            <tr>
              <td class="mono" dir="ltr"><?= show_time($l['checked_at']) ?></td>
              <td><?= chip($l['result_returned']) ?></td>
              <td>
<?php if ($l['user_name'] !== null): ?>
                <?= e($l['user_name']) ?><span class="table__sub" dir="ltr"><?= e($l['user_mobile']) ?></span>
<?php else: ?>
                <span class="muted"><?= e(t('Guest')) ?></span>
<?php endif; ?>
              </td>
              <td class="mono" dir="ltr"><?= e($l['ip_address']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
