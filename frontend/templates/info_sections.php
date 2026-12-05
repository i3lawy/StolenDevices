<?php

?>
    <div class="doc">
<?php foreach ($sections as $number => $section): ?>
      <div class="card" id="section-<?= $number + 1 ?>">
        <h2 class="card__title"><?= e($section['title']) ?></h2>
<?php if (!empty($section['text'])): ?>
        <p class="doc__text"><?= e($section['text']) ?></p>
<?php endif; ?>
<?php if (!empty($section['items'])): ?>
        <ul class="doc__list">
<?php foreach ($section['items'] as $item): ?>
<?php if (is_array($item)): ?>
          <li><strong><?= e($item[0]) ?></strong> <?= e($item[1]) ?></li>
<?php else: ?>
          <li><?= e($item) ?></li>
<?php endif; ?>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
      </div>
<?php endforeach; ?>
    </div>
