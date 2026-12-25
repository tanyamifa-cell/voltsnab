<?php
/** @var array $feed */
$feedEmptyText = $feedEmptyText ?? 'Пока изменений нет. Измените цену, остаток или заказ в 1С — событие появится здесь через пару секунд.';
?>
<?php if (!$feed): ?>
  <div class="feed-empty">
    <span class="feed-empty__icon"><?= icon('sync') ?></span>
    <p><?= e($feedEmptyText) ?></p>
  </div>
<?php else: ?>
  <ul class="feed">
    <?php foreach ($feed as $event): $meta = feed_kind_meta((string) $event['kind']); ?>
      <li class="feed__item">
        <span class="feed__icon <?= e($meta['class']) ?>"><?= icon($meta['icon']) ?></span>
        <div class="feed__body">
          <strong><?= e($event['title']) ?></strong>
          <?php if ($event['detail'] !== ''): ?><span><?= e($event['detail']) ?></span><?php endif; ?>
        </div>
        <time datetime="<?= e($event['created_at']) ?>"><?= e(time_ago_ru($event['created_at'])) ?></time>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
