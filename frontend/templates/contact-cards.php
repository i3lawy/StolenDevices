      <div class="auth-grid">
        <div class="card">
          <h2 class="card__title"><?= e(t('Email us')) ?></h2>
          <p class="card__lede"><?= e(t('For help with your account, shop CR documents and anything else.')) ?></p>
          <p class="contact__value"><span dir="ltr"><?= e(CONTACT_EMAIL) ?></span></p>
          <a class="btn btn--dark contact__action" href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(t('Write an email')) ?></a>
          <p class="card__note"><?= e(t('We answer on working days.')) ?></p>
        </div>

<?php if (CONTACT_PHONE !== ''): ?>
                
        <div class="card">
              
          <h2 class="card__title"><?= e(t('Call us')) ?></h2>
              
          <p class="card__lede"><?= e(t('Talk to the support team during working hours.')) ?></p>
              
          <p class="contact__value"><span dir="ltr"><?= e(CONTACT_PHONE) ?></span></p>
              
          <a class="btn btn--dark contact__action" href="tel:<?= e(only_digits_and_letters(CONTACT_PHONE)) ?>"><?= e(t('Call')) ?></a>
              
        </div>
            
<?php endif; ?>

        <div class="card">
          <h2 class="card__title"><?= e(t('Report a stolen device')) ?></h2>
          <p class="card__lede"><?= e(t('Report the theft to the police first. Then sign in and file a theft report, so the serial is flagged in every lookup.')) ?></p>
<?php if ($me === null): ?>
          <a class="btn btn--light contact__action" href="<?= e(url('/signin.php')) ?>"><?= e(t('Sign in')) ?></a>
<?php else: ?>
          <a class="btn btn--light contact__action" href="<?= e(home_for_role($me['role'])) ?>"><?= e(t('Go to your dashboard')) ?></a>
<?php endif; ?>
        </div>

        <div class="card">
          <h2 class="card__title"><?= e(t('Your personal data')) ?></h2>
          <p class="card__lede"><?= e(t('To see, correct or delete your data under PDPL, email us with the subject "Data request" from your registered details.')) ?></p>
          <a class="btn btn--light contact__action" href="<?= e(url('/privacy')) ?>"><?= e(t('Read the Privacy notice')) ?></a>
        </div>
      </div>
