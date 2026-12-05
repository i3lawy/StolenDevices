<?php

$arrow = ' <span class="activity__arrow flip-rtl" aria-hidden="true">→</span> ';
?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Time')) ?></th>
<?php if ($showReport): ?>
            <th><?= e(t('Report')) ?></th>
<?php endif; ?>
            <th><?= e(t('Change')) ?></th><th><?= e(t('By')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($activity)): ?>
            <tr><td class="table__empty" colspan="<?= $showReport ? 4 : 3 ?>"><?= e(t('No case activity yet.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($activity as $a): ?>
            <tr>
              <td class="mono" dir="ltr"><?= show_time($a['created_at']) ?></td>
<?php if ($showReport): ?>
              <td>
<?php if ($a['report_id'] !== null): ?>
                <a class="mono" dir="ltr" href="<?= e(url('/officer/case.php?id=')) ?><?= (int) $a['report_id'] ?>"><?= e($a['report_code']) ?></a>
<?php else: ?>
                —
<?php endif; ?>
                <span class="table__sub"><?= e($a['model']) ?> · <span dir="ltr"><?= e($a['serial_number']) ?></span></span>
              </td>
<?php endif; ?>
              <td class="activity__change"><?= describe_case_change($a, $arrow) ?></td>
              <td>
<?php if ($a['actor_name'] !== null): ?>
                <?= e($a['actor_name']) ?><span class="table__sub"><?= e(role_label((string) $a['actor_role'])) ?></span>
<?php else: ?>
                <span class="muted"><?= e(t('System')) ?></span>
<?php endif; ?>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
