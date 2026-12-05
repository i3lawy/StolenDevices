<?php

$pageScripts = $pageScripts ?? [];
$notice = null;
// The help chatbot is on every page; it needs api.js (loaded first) for the serial lookup.
$allScripts = array_values(array_unique(array_merge(['/js/api.js'], $pageScripts, ['/js/chatbot.js'])));
if (in_array('/js/dashboard.js', $pageScripts, true)) {
    $notice = $_SESSION['dashboard_notice'] ?? null;
    unset($_SESSION['dashboard_notice']);
}
?>
<?php if ($notice !== null): ?>
<div id="toast" class="toast" role="status"><?= e(t($notice)) ?></div>
<?php endif; ?>
<footer class="site-footer">
  <div class="site-footer__inner">
    <span><?= e(t('© {year} CheckSerialNum. Data handled under PDPL.', ['year' => date('Y')])) ?></span>
    <div class="site-footer__links">
      <a href="<?= e(url('/privacy')) ?>"><?= e(t('Privacy')) ?></a><span aria-hidden="true">/</span><a href="<?= e(url('/terms')) ?>"><?= e(t('Terms')) ?></a><span aria-hidden="true">/</span><a href="<?= e(url('/contact')) ?>"><?= e(t('Contact')) ?></a>
    </div>
  </div>
</footer>
</div>
</div>
<?php foreach ($allScripts as $src): ?>
<script src="<?= e(asset($src)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
