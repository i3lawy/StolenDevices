<?php

require_once __DIR__ . '/../../backend/includes/init.php';

$user = current_user();
if ($user !== null) {
    redirect(home_for_role($user['role']));
}

$pageTitle = t('CheckSerialNum — Sign in or create an account');
$pagePath = '/signin.php';
$pageDescription = t('Sign in or create a free account to register your devices, report a theft or manage cases on CheckSerialNum.');
$pageScripts = ['/js/api.js', '/js/auth.js'];
$isArabic = current_lang() === 'ar';

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Account">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero hero--compact">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="cta__ring"></div></div>
        <span class="tag hero__tag"><?= e(t('Your account')) ?></span>
      </div>
      <h1 class="hero__title hero__title--sm"><?= e(t('Sign in to protect')) ?> <span class="muted"><?= e(t('the devices you own.')) ?></span></h1>
      <p class="hero__lede"><?= e(t('Register phones, tablets and laptops, and report theft so the serial is flagged everywhere.')) ?></p>

      <div class="auth-grid">
        <div class="card" id="signin">
          <h2 class="card__title"><?= e(t('Sign in')) ?></h2>
          <p class="card__lede"><?= e(t('Use the mobile number you registered with.')) ?></p>
<?php if (isset($_GET['reset'])): ?>
          <p class="notice" role="status"><?= e(t('Your password was changed. Sign in with the new one.')) ?></p>
<?php endif; ?>

          <form class="form" id="signin-form" action="<?= e(url('/api/login.php')) ?>" method="post" novalidate>
            <div class="field">
              <label class="field__label" for="signin-mobile"><?= e(t('Mobile number')) ?></label>
              <input class="field__input field__input--mono" id="signin-mobile" name="mobile" type="tel" dir="auto"
                     inputmode="numeric" autocomplete="tel" placeholder="05XXXXXXXX" maxlength="14">
            </div>
            <div class="field">
              <label class="field__label" for="signin-password"><?= e(t('Password')) ?></label>
              <input class="field__input" id="signin-password" name="password" type="password" autocomplete="current-password">
            </div>
            <div class="form__error" role="alert" hidden></div>
            <button class="btn btn--dark btn--block" type="submit"><span data-label><?= e(t('Sign in')) ?></span> <span class="flip-rtl" aria-hidden="true">↗</span></button>
          </form>
          <p class="card__note"><a class="link" href="<?= e(url('/forgot.php')) ?>"><?= e(t('Forgot password?')) ?></a> · <?= e(t("You'll be signed out after 15 minutes of inactivity.")) ?></p>
        </div>

        <div class="card" id="register">
          <h2 class="card__title"><?= e(t('Create an account')) ?></h2>
          <p class="card__lede"><?= e(t("For device owners and shops. You'll need your National ID or Iqama.")) ?></p>

          <form class="form" id="register-form" action="<?= e(url('/api/register.php')) ?>" method="post" novalidate>
            <fieldset class="segmented" aria-label="<?= e(t('Account type')) ?>">
              <label class="segmented__option"><input type="radio" name="role" value="registered_user" checked><span><?= e(t('Device owner')) ?></span></label>
              <label class="segmented__option"><input type="radio" name="role" value="shop_owner"><span><?= e(t('Shop owner')) ?></span></label>
            </fieldset>
            <div class="field" id="cr-field" hidden>
              <label class="field__label" for="register-cr"><?= e(t('Commercial Registration (CR)')) ?></label>
              <input class="field__input" id="register-cr" name="cr_document" type="file" accept="application/pdf,image/jpeg">
              <span class="field__hint"><?= e(t('Upload your CR certificate. PDF or JPG, up to 5 MB.')) ?></span>
            </div>
            <div class="field">
              <label class="field__label" for="register-name"><?= e(t('Full name')) ?></label>
              <input class="field__input" id="register-name" name="full_name" autocomplete="name" maxlength="150">
            </div>
            <div class="field">
              <label class="field__label" for="register-national-id"><?= e(t('National ID or Iqama')) ?></label>
              <input class="field__input field__input--mono" id="register-national-id" name="national_id" dir="auto"
                     inputmode="numeric" autocomplete="off" placeholder="<?= e(t('10 digits')) ?>" maxlength="10">
            </div>
            <div class="field">
              <label class="field__label" for="register-mobile"><?= e(t('Mobile number')) ?></label>
              <input class="field__input field__input--mono" id="register-mobile" name="mobile" type="tel" dir="auto"
                     inputmode="numeric" autocomplete="tel" placeholder="05XXXXXXXX" maxlength="14">
            </div>
            <div class="field-row">
              <div class="field">
                <label class="field__label" for="register-password"><?= e(t('Password')) ?></label>
                <input class="field__input" id="register-password" name="password" type="password" autocomplete="new-password" placeholder="<?= e(t('8+ characters')) ?>">
              </div>
              <div class="field">
                <label class="field__label" for="register-confirm"><?= e(t('Confirm password')) ?></label>
                <input class="field__input" id="register-confirm" name="password_confirm" type="password" autocomplete="new-password">
              </div>
            </div>
            <div class="field">
              <span class="field__label" id="register-lang-label"><?= e(t('Preferred language')) ?></span>
              <div class="segmented" role="radiogroup" aria-labelledby="register-lang-label">
                <label class="segmented__option"><input type="radio" name="preferred_language" value="English"<?= $isArabic ? '' : ' checked' ?>><span lang="en">English</span></label>
                <label class="segmented__option"><input type="radio" name="preferred_language" value="Arabic"<?= $isArabic ? ' checked' : '' ?>><span lang="ar">العربية</span></label>
              </div>
            </div>
            <div class="field">
              <label class="check"><input type="checkbox" name="terms" id="register-terms"><span><?= e(t('I agree to the')) ?> <a href="<?= e(url('/terms')) ?>"><?= e(t('Terms')) ?></a> <?= e(t('and the')) ?> <a href="<?= e(url('/privacy')) ?>"><?= e(t('Privacy notice')) ?></a><?= e(t(', including how my data is handled under PDPL.')) ?></span></label>
            </div>
            <div class="form__error" role="alert" hidden></div>
            <button class="btn btn--dark btn--block" type="submit"><span data-label><?= e(t('Create account')) ?></span> <span class="flip-rtl" aria-hidden="true">↗</span></button>
          </form>
        </div>
      </div>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
