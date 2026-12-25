<?php
/** @var array $user */
/** @var array $leads */
$newCount = count(array_filter($leads, fn ($l) => $l['status'] === 'new'));
?>
<div class="page-title">
  <div>
    <h1>Заявки на подключение</h1>
    <p>Новых: <?= $newCount ?> · всего: <?= count($leads) ?> · заявки с публичной формы «Стать партнёром»</p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/become-partner" target="_blank">Открыть форму заявки <?= icon('external') ?></a>
  </div>
</div>

<?php if (!$leads): ?>
  <div class="card">
    <div class="empty-state">
      <span class="empty-state__icon"><?= icon('mail') ?></span>
      <h2>Заявок пока нет</h2>
      <p>Когда компания оставит заявку на подключение, она появится здесь.</p>
    </div>
  </div>
<?php else: ?>
  <div class="lead-list">
    <?php foreach ($leads as $lead): $lm = lead_status_meta((string) $lead['status']); ?>
      <article class="card lead-card">
        <div class="lead-card__head">
          <div>
            <h2><?= e($lead['company']) ?> <span class="badge <?= e($lm['class']) ?> badge--xs"><?= e($lm['label']) ?></span></h2>
            <span class="lead-card__date"><?= e(format_date_ru($lead['created_at'], true)) ?> · <?= e(time_ago_ru($lead['created_at'])) ?></span>
          </div>
          <form method="post" action="/admin/leads/<?= (int) $lead['id'] ?>/status">
            <?= csrf_field() ?>
            <?php if ($lead['status'] === 'new'): ?>
              <button class="btn btn--dark btn--sm" type="submit"><?= icon('check') ?> Отметить обработанной</button>
            <?php else: ?>
              <button class="btn btn--ghost btn--sm" type="submit">Вернуть в новые</button>
            <?php endif; ?>
          </form>
        </div>
        <div class="lead-card__contacts">
          <span><?= icon('user') ?> <?= e($lead['contact_name']) ?></span>
          <a href="tel:<?= e(preg_replace('/[^\d+]/', '', (string) $lead['phone'])) ?>"><?= icon('phone') ?> <?= e($lead['phone']) ?></a>
          <a href="mailto:<?= e($lead['email']) ?>"><?= icon('mail') ?> <?= e($lead['email']) ?></a>
        </div>
        <?php if ($lead['comment'] !== ''): ?>
          <p class="lead-card__comment"><?= e($lead['comment']) ?></p>
        <?php endif; ?>
        <?php if ($lead['processed_at']): ?>
          <span class="lead-card__processed">Обработана <?= e(format_date_ru($lead['processed_at'], true)) ?></span>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
