<?php

$arrow = ' <span class="activity__arrow flip-rtl" aria-hidden="true">→</span> ';
?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e(t('Time')) ?></th><th><?= e(t('Change')) ?></th><th><?= e(t('Account')) ?></th>
            <th><?= e(t('By')) ?></th><th><?= e(t('IP address')) ?></th>
          </tr></thead>
          <tbody>
<?php if (empty($adminActivity)): ?>
            <tr><td class="table__empty" colspan="5"><?= e(t('No admin activity yet.')) ?></td></tr>
<?php endif; ?>
<?php foreach ($adminActivity as $a): ?>
            <tr>
              <td class="mono" dir="ltr"><?= show_time($a['created_at']) ?></td>
              <td class="activity__change"><?= describe_admin_change($a, $arrow) ?></td>
              <td>
<?php if ($a['target_name'] !== null): ?>
                <?= e($a['target_name']) ?><span class="table__sub mono" dir="ltr"><?= e($a['target_mobile']) ?></span>
<?php else: ?>
                —
<?php endif; ?>
              </td>
              <td>
<?php if ($a['actor_name'] !== null): ?>
                <?= e($a['actor_name']) ?><span class="table__sub"><?= e(role_label((string) $a['actor_role'])) ?></span>
<?php else: ?>
                <span class="muted"><?= e(t('System')) ?></span>
<?php endif; ?>
              </td>
              <td class="mono" dir="ltr"><?= e($a['ip_address'] ?? '—') ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
