<?php

require __DIR__ . '/../../../backend/includes/init.php';

$me = require_page_role('admin');

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'role' => (string) ($_GET['role'] ?? ''),
    'status' => (string) ($_GET['status'] ?? ''),
];
$stats = admin_stats();
$users = admin_users($filters);
$invites = recent_invites();
$activity = case_activity([], 8);
$adminActivity = admin_activity([], 8);
$recentChecks = serial_checks([], 8);

$roleOptions = [
    'registered_user' => 'Device owner',
    'shop_owner' => 'Shop owner',
    'case_officer' => 'Case officer',
    'admin' => 'Admin',
];
$statusOptions = ['active' => 'Active', 'suspended' => 'Suspended', 'locked' => 'Locked'];

$userStatsLabel = t('owners {owners} · shops {shops} · officers {officers}', [
    'owners' => $stats['roles']['registered_user'],
    'shops' => $stats['roles']['shop_owner'],
    'officers' => $stats['roles']['case_officer'],
]);

$pageTitle = t('Administration') . ' — CheckSerialNum';
$pageStyles = ['/css/dashboard.css'];
$pageScripts = ['/js/api.js', '/js/dashboard.js', '/js/doc-viewer.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Admin dashboard">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="dash-head">
      <div>
        <span class="tag"><?= e(t('Admin')) ?></span>
        <h1 class="dash-title"><?= e(t('Platform overview')) ?> <span class="muted"><?= e(t('and user accounts.')) ?></span></h1>
      </div>
      <div class="dash-head__actions">
        <a class="btn btn--light" href="<?= e(url('/officer/audit.php')) ?>"><?= e(t('Audit log')) ?></a>
        <a class="btn btn--light" href="<?= e(url('/officer/')) ?>"><?= e(t('Open case queue')) ?></a>
      </div>
    </div>

    <div class="stats">
      <div class="stat"><div class="stat__value"><?= $stats['users'] ?></div><div class="stat__label"><?= e(t('Users')) ?> · <?= e($userStatsLabel) ?></div></div>
      <div class="stat<?= $stats['restricted'] > 0 ? ' stat--alert' : '' ?>"><div class="stat__value"><?= $stats['restricted'] ?></div><div class="stat__label"><?= e(t('Locked, suspended or over the sign-in limit')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $stats['devices'] ?></div><div class="stat__label"><?= e(t('Registered devices')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $stats['blacklisted'] ?></div><div class="stat__label"><?= e(t('Blacklisted devices')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $stats['open_reports'] ?></div><div class="stat__label"><?= e(t('Open cases')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $stats['lookups_24h'] ?></div><div class="stat__label"><?= e(t('Lookups, 24 h')) ?></div></div>
      <div class="stat"><div class="stat__value"><?= $stats['hits_24h'] ?></div><div class="stat__label"><?= e(t('Stolen or flagged lookups, 24 h')) ?></div></div>
    </div>
  </section>

  <section class="panel panel--content">
    <div class="card" id="audit">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Recent case activity')) ?></h2>
        <a class="card__count" href="<?= e(url('/officer/audit.php')) ?>"><?= e(t('Open full audit log')) ?></a>
      </div>
<?php
$showReport = true;
require FRONTEND_ROOT . '/templates/case_activity_table.php';
?>
    </div>

    <div class="card" id="admin-activity">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Recent admin activity')) ?></h2>
        <a class="card__count" href="<?= e(url('/officer/audit.php?view=admin#log')) ?>"><?= e(t('Open full audit log')) ?></a>
      </div>
<?php require FRONTEND_ROOT . '/templates/admin_activity_table.php'; ?>
    </div>

    <div class="card" id="recent-checks">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Latest serial checks')) ?></h2>
        <a class="card__count" href="<?= e(url('/officer/audit.php?view=checks')) ?>"><?= e(t('Open full audit log')) ?></a>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th><?= e(t('Time')) ?></th><th><?= e(t('Serial')) ?></th><th><?= e(t('Result')) ?></th><th><?= e(t('Checked by')) ?></th><th><?= e(t('IP address')) ?></th></tr></thead>
          <tbody>
<?php if (empty($recentChecks)): ?>
            <tr><td class="table__empty" colspan="5"><?= e(t('No checks match these filters.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($recentChecks as $l): ?>
            <tr>
              <td class="mono" dir="ltr"><?= show_time($l['checked_at']) ?></td>
              <td class="mono" dir="ltr"><a href="<?= e(url('/officer/audit.php?view=checks&q=')) ?><?= e(rawurlencode($l['serial_entered'])) ?>#log"><?= e($l['serial_entered']) ?></a></td>
              <td><?= chip($l['result_returned']) ?></td>
              <td><?= $l['user_name'] !== null ? e($l['user_name']) : '<span class="muted">' . e(t('Guest')) . '</span>' ?></td>
              <td class="mono" dir="ltr"><?= e($l['ip_address']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card" id="users">
      <div class="card__head">
        <h2 class="card__title"><?= e(t('Users')) ?></h2>
        <span class="card__count"><?= e(t('{n} shown', ['n' => count($users)])) ?></span>
      </div>

      <form class="filters" method="get" action="<?= e(url('/admin/#users')) ?>" role="search">
        <input class="field__input field__input--grow" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('Name or mobile number')) ?>" aria-label="<?= e(t('Name or mobile number')) ?>">
        <select class="field__input" name="role" aria-label="<?= e(t('Role')) ?>"><?= options(['' => 'All roles'] + $roleOptions, $filters['role']) ?></select>
        <select class="field__input" name="status" aria-label="<?= e(t('Status')) ?>"><?= options(['' => 'Any status'] + $statusOptions, $filters['status']) ?></select>
        <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Filter')) ?></button>
      </form>

      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Name')) ?></th><th><?= e(t('Joined')) ?></th><th><?= e(t('Devices')) ?></th>
            <th><?= e(t('Failed sign-ins')) ?></th><th><?= e(t('Status')) ?></th><th><?= e(t('Role and access')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($users)): ?>
            <tr><td class="table__empty" colspan="6"><?= e(t('No users match these filters.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($users as $u): ?>
            <tr>
              <td>
                <?= e($u['full_name']) ?><span class="table__sub mono" dir="ltr"><?= e($u['mobile_number']) ?></span>
<?php if ($u['has_cr']): ?>
                <span class="table__sub"><a href="<?= e(url('/cr-document.php?user=')) ?><?= (int) $u['user_id'] ?>" target="_blank" rel="noopener" data-doc-viewer="<?= e(t('Commercial Registration') . ' · ' . $u['full_name']) ?>"><?= e(t('CR document')) ?></a></span>
<?php elseif ($u['role'] === 'shop_owner'): ?>
                <span class="table__sub"><?= e(t('No CR document')) ?></span>
<?php endif; ?>
              </td>
              <td><?= show_date($u['created_at']) ?></td>
              <td><?= (int) $u['devices'] ?></td>
              <td><?= (int) $u['failed_login_attempts'] ?></td>
              <td><?= chip($u['status']) ?></td>
              <td>
<?php if ((int) $u['user_id'] === $me['id']): ?>
                <?= e(role_label($u['role'])) ?> · <span class="muted"><?= e(t('you')) ?></span>
<?php else: ?>
                <form class="row-form" data-endpoint="update-user">
                  <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                  <select class="field__input" name="role" aria-label="<?= e(t('Role for {name}', ['name' => $u['full_name']])) ?>"><?= options($roleOptions, $u['role']) ?></select>
                  <select class="field__input" name="status" aria-label="<?= e(t('Status for {name}', ['name' => $u['full_name']])) ?>"><?= options($statusOptions, $u['status']) ?></select>
                  <button class="btn btn--dark btn--sm" type="submit"><?= e(t('Save')) ?></button>
                </form>
                <form class="row-form row-form--secondary" data-endpoint="create-reset" data-result="link" data-result-target="#reset-result"
                      data-confirm="<?= e(t('Create a password reset link for {name}? Only do this after confirming who is asking.', ['name' => $u['full_name']])) ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                  <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('Password reset link')) ?></button>
                </form>
<?php endif; ?>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="link-box" id="reset-result" hidden>
        <span class="field__label"><?= e(t('Password reset link for')) ?> <strong data-result-name></strong> — <?= e(t('works once, for 24 hours. Send it to them directly.')) ?></span>
        <div class="link-box__row">
          <input class="field__input field__input--mono" data-result-value readonly dir="ltr" aria-label="<?= e(t('Password reset link')) ?>">
          <button class="btn btn--ghost btn--sm" type="button" data-copy data-copied="<?= e(t('Copied')) ?>"><?= e(t('Copy')) ?></button>
        </div>
      </div>
      <p class="card__note"><?= e(t('Saving a user as Active also clears their failed sign-ins, which lifts a temporary lock.')) ?></p>
    </div>

    <div class="dash-grid">
      <div class="card" id="invite">
        <h2 class="card__title"><?= e(t('Invite a case officer or admin')) ?></h2>
        <p class="card__lede"><?= e(t('Creates a sign-up link for that role. It works once and expires after {n} hours.', ['n' => INVITE_VALID_HOURS])) ?></p>
        <form class="form" data-endpoint="create-invite" data-result="link" novalidate>
          <div class="field">
            <span class="field__label" id="invite-role-label"><?= e(t('Role')) ?></span>
            <div class="segmented" role="radiogroup" aria-labelledby="invite-role-label">
              <label class="segmented__option"><input type="radio" name="role" value="case_officer" checked><span><?= e(t('Case officer')) ?></span></label>
              <label class="segmented__option"><input type="radio" name="role" value="admin"><span><?= e(t('Admin')) ?></span></label>
            </div>
          </div>
          <div class="field">
            <label class="field__label" for="invite-label"><?= e(t('Who is it for? (optional)')) ?></label>
            <input class="field__input" id="invite-label" name="label" maxlength="150" placeholder="<?= e(t('e.g. Riyadh region officer')) ?>">
          </div>
          <div class="form__error" role="alert" hidden></div>
          <button class="btn btn--dark btn--block" type="submit"><?= e(t('Create invite link')) ?></button>
          <div class="link-box" data-result-box hidden>
            <span class="field__label"><?= e(t('Send this link to the person. It is shown only once.')) ?></span>
            <div class="link-box__row">
              <input class="field__input field__input--mono" data-result-value readonly dir="ltr" aria-label="<?= e(t('Invite link')) ?>">
              <button class="btn btn--ghost btn--sm" type="button" data-copy data-copied="<?= e(t('Copied')) ?>"><?= e(t('Copy')) ?></button>
            </div>
            <a class="field__hint" href="<?= e(url('/admin/?invited=1#invites')) ?>"><?= e(t('Done — refresh the invite list')) ?></a>
          </div>
        </form>
      </div>

      <div class="card" id="invites">
        <div class="card__head">
          <h2 class="card__title"><?= e(t('Recent invites')) ?></h2>
          <span class="card__count"><?= e(t('{n} shown', ['n' => count($invites)])) ?></span>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th><?= e(t('For')) ?></th><th><?= e(t('Role')) ?></th><th><?= e(t('Status')) ?></th><th></th></tr></thead>
            <tbody>
<?php if (empty($invites)): ?>
              <tr><td class="table__empty" colspan="4"><?= e(t('No invites yet.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($invites as $inv): ?>
              <tr>
                <td><?= e($inv['label'] ?? '—') ?><span class="table__sub"><?= e(t('By {name}', ['name' => $inv['created_by_name']])) ?> · <?= show_date($inv['created_at']) ?></span></td>
                <td><?= e(role_label($inv['role'])) ?></td>
                <td>
                  <?= chip($inv['state']) ?>
<?php if ($inv['state'] === 'used'): ?>
                  <span class="table__sub"><?= e($inv['used_by_name'] ?? '—') ?></span>
<?php elseif ($inv['state'] === 'pending'): ?>
                  <span class="table__sub"><?= e(t('Expires {date}', ['date' => substr($inv['expires_at'], 0, 16)])) ?></span>
<?php endif; ?>
                </td>
                <td>
<?php if ($inv['state'] === 'pending'): ?>
                  <form class="row-form" data-endpoint="revoke-invite" data-confirm="<?= e(t('Revoke this invite? The link will stop working.')) ?>">
                    <input type="hidden" name="invite_id" value="<?= (int) $inv['invite_id'] ?>">
                    <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('Revoke')) ?></button>
                  </form>
<?php endif; ?>
                </td>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="dash-grid">
      <div class="card" id="create-user">
        <h2 class="card__title"><?= e(t('Create an account')) ?></h2>
        <p class="card__lede"><?= e(t('Case officers and admins can only be added here. Share the temporary password with them directly.')) ?></p>
        <form class="form" data-endpoint="create-user" novalidate>
          <div class="field">
            <label class="field__label" for="new-role"><?= e(t('Role')) ?></label>
            <select class="field__input" id="new-role" name="role"><?= options($roleOptions, 'case_officer') ?></select>
          </div>
          <div class="field">
            <label class="field__label" for="new-name"><?= e(t('Full name')) ?></label>
            <input class="field__input" id="new-name" name="full_name" maxlength="150" autocomplete="off">
          </div>
          <div class="field-row">
            <div class="field">
              <label class="field__label" for="new-national-id"><?= e(t('National ID or Iqama')) ?></label>
              <input class="field__input field__input--mono" id="new-national-id" name="national_id" dir="auto" inputmode="numeric" maxlength="10" autocomplete="off">
            </div>
            <div class="field">
              <label class="field__label" for="new-mobile"><?= e(t('Mobile number')) ?></label>
              <input class="field__input field__input--mono" id="new-mobile" name="mobile" dir="auto" inputmode="numeric" maxlength="14" placeholder="05XXXXXXXX" autocomplete="off">
            </div>
          </div>
          <div class="field">
            <label class="field__label" for="new-password"><?= e(t('Temporary password')) ?></label>
            <input class="field__input" id="new-password" name="password" type="password" autocomplete="new-password" placeholder="<?= e(t('8+ characters')) ?>">
          </div>
          <div class="form__error" role="alert" hidden></div>
          <button class="btn btn--dark btn--block" type="submit"><?= e(t('Create account')) ?></button>
        </form>
      </div>

      <div class="card">
        <h2 class="card__title"><?= e(t('Accounts by role')) ?></h2>
        <div class="table-wrap">
          <table class="table">
            <tbody>
<?php foreach ($roleOptions as $role => $label): ?>
              <tr><td><?= e(t($label)) ?></td><td><?= $stats['roles'][$role] ?></td></tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
