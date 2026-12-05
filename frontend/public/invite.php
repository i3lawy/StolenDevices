<?php

require __DIR__ . '/../../backend/includes/init.php';

$token = (string) ($_GET['token'] ?? '');
$invite = find_open_invite($token);
$signedIn = current_user();
$isArabic = current_lang() === 'ar';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$pageTitle = t('Staff invitation') . ' — CheckSerialNum';
$pageScripts = ['/js/api.js', '/js/auth.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Staff invite">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero hero--compact">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="cta__ring"></div></div>
        <span class="tag hero__tag"><?= e(t('Staff invitation')) ?></span>
      </div>
<?php if ($invite === null): ?>
      <h1 class="hero__title hero__title--sm"><?= e(t('This invite link')) ?> <span class="muted"><?= e(t("can't be used.")) ?></span></h1>
      <p class="hero__lede"><?= e(t('This invite link is invalid or has expired. Ask an admin for a new one.')) ?></p>
<?php elseif ($signedIn !== null): ?>
      <h1 class="hero__title hero__title--sm"><?= e(t("You're invited as")) ?> <span class="muted"><?= e(role_label($invite['role'])) ?>.</span></h1>
      <p class="hero__lede"><?= e(t('You are signed in as {name}. Sign out first, then open this link again to create the new account.', ['name' => $signedIn['name']])) ?></p>
<?php else: ?>
      <h1 class="hero__title hero__title--sm"><?= e(t("You're invited as")) ?> <span class="muted"><?= e(role_label($invite['role'])) ?>.</span></h1>
      <p class="hero__lede"><?= e(t('Create your account to get started. This link works once and expires on {date}.', ['date' => substr($invite['expires_at'], 0, 16)])) ?></p>

      <div class="auth-grid auth-grid--single">
        <div class="card">
          <h2 class="card__title"><?= e(t('Create your account')) ?></h2>
          <form class="form" id="invite-form" method="post" novalidate>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field">
              <label class="field__label" for="invite-name"><?= e(t('Full name')) ?></label>
              <input class="field__input" id="invite-name" name="full_name" autocomplete="name" maxlength="150">
            </div>
            <div class="field-row">
              <div class="field">
                <label class="field__label" for="invite-national-id"><?= e(t('National ID or Iqama')) ?></label>
                <input class="field__input field__input--mono" id="invite-national-id" name="national_id" dir="auto"
                       inputmode="numeric" autocomplete="off" placeholder="<?= e(t('10 digits')) ?>" maxlength="10">
              </div>
              <div class="field">
                <label class="field__label" for="invite-mobile"><?= e(t('Mobile number')) ?></label>
                <input class="field__input field__input--mono" id="invite-mobile" name="mobile" type="tel" dir="auto"
                       inputmode="numeric" autocomplete="tel" placeholder="05XXXXXXXX" maxlength="14">
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label class="field__label" for="invite-password"><?= e(t('Password')) ?></label>
                <input class="field__input" id="invite-password" name="password" type="password" autocomplete="new-password" placeholder="<?= e(t('8+ characters')) ?>">
              </div>
              <div class="field">
                <label class="field__label" for="invite-confirm"><?= e(t('Confirm password')) ?></label>
                <input class="field__input" id="invite-confirm" name="password_confirm" type="password" autocomplete="new-password">
              </div>
            </div>
            <div class="field">
              <span class="field__label" id="invite-lang-label"><?= e(t('Preferred language')) ?></span>
              <div class="segmented" role="radiogroup" aria-labelledby="invite-lang-label">
                <label class="segmented__option"><input type="radio" name="preferred_language" value="English"<?= $isArabic ? '' : ' checked' ?>><span lang="en">English</span></label>
                <label class="segmented__option"><input type="radio" name="preferred_language" value="Arabic"<?= $isArabic ? ' checked' : '' ?>><span lang="ar">العربية</span></label>
              </div>
            </div>
            <div class="field">
              <label class="check"><input type="checkbox" name="terms" id="invite-terms"><span><?= e(t('I agree to the')) ?> <a href="<?= e(url('/terms')) ?>"><?= e(t('Terms')) ?></a> <?= e(t('and the')) ?> <a href="<?= e(url('/privacy')) ?>"><?= e(t('Privacy notice')) ?></a><?= e(t(', including how my data is handled under PDPL.')) ?></span></label>
            </div>
            <div class="form__error" role="alert" hidden></div>
            <button class="btn btn--dark btn--block" type="submit"><span data-label><?= e(t('Create account')) ?></span> <span class="flip-rtl" aria-hidden="true">↗</span></button>
          </form>
        </div>
      </div>
<?php endif; ?>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
