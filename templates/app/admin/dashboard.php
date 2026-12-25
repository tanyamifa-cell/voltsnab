<?php
/** @var array $user */
/** @var array $orders */
/** @var int $ordersTotal */
/** @var int $leadsNew */
/** @var array $debtors */
/** @var array $feed */
/** @var array $sync */
/** @var array $stats */
$isAdmin = $user['role'] === 'admin';
?>
<div class="page-title">
  <div>
    <h1>Обзор</h1>
    <p>Панель управления порталом · данные из 1С на <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span> · версия #<?= (int) $sync['revision'] ?></p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/1c/" target="_blank" rel="noopener"><?= icon('external') ?> Эмулятор 1С</a>
    <?php if ($isAdmin): ?>
      <a class="btn btn--primary" href="/admin/sync">Обмен с 1С <span class="btn__icon"><?= icon('arrow') ?></span></a>
    <?php else: ?>
      <a class="btn btn--primary" href="/admin/orders">Все заказы <span class="btn__icon"><?= icon('arrow') ?></span></a>
    <?php endif; ?>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi">
    <span class="kpi__label">Заказы в работе</span>
    <strong class="kpi__value"><?= (int) $stats['active_orders'] ?></strong>
    <span class="kpi__sub">Всего заказов: <?= (int) $stats['orders'] ?> · <a href="/admin/orders">смотреть</a></span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Задолженность дилеров</span>
    <strong class="kpi__value"><?= format_money($stats['debt_total']) ?></strong>
    <span class="kpi__sub">По всем контрагентам из 1С</span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Новые заявки</span>
    <strong class="kpi__value<?= $leadsNew > 0 ? ' kpi__value--accent' : '' ?>"><?= (int) $leadsNew ?></strong>
    <span class="kpi__sub"><a href="/admin/leads">Перейти к заявкам</a></span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Позиций в каталоге</span>
    <strong class="kpi__value"><?= (int) $stats['products'] ?></strong>
    <span class="kpi__sub"><?= (int) $stats['categories'] ?> категорий · <?= (int) $stats['counterparties'] ?> контрагентов</span>
  </div>
  <div class="kpi kpi--sync">
    <span class="kpi__label">Обмен с 1С</span>
    <strong class="kpi__value kpi__value--sm"><?= $sync['ok'] ? 'На связи' : 'Ошибка' ?></strong>
    <span class="kpi__sub">Версия #<?= (int) $sync['revision'] ?> · режим: <?= $sync['mode'] === 'http' ? 'реальная 1С' : 'эмулятор' ?></span>
  </div>
</div>

<div class="dash-grid">
  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Последние заказы</h2>
      <a class="card__link" href="/admin/orders">Все заказы</a>
    </div>
    <?php if (!$orders): ?>
      <div class="empty-inline"><p>Заказов пока нет.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--compact">
          <thead><tr><th>Заказ</th><th>Клиент</th><th class="num">Сумма</th><th>Статус</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $o): $sm = order_status_meta((string) $o['status']); ?>
              <tr>
                <td><a class="link-strong" href="/admin/orders/<?= (int) $o['id'] ?>"><?= e($o['number']) ?></a></td>
                <td><?= e($o['counterparty_name'] ?? '—') ?></td>
                <td class="num"><strong><?= format_money($o['total']) ?></strong></td>
                <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['short']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Лента изменений из 1С</h2>
      <span class="card__sub">обновляется сама</span>
    </div>
    <?php require TEMPLATES_DIR . '/partials/feed_list.php'; ?>
  </section>
</div>

<div class="dash-grid">
  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Крупнейшие должники</h2>
      <a class="card__link" href="/admin/clients">Все клиенты</a>
    </div>
    <?php if (!$debtors): ?>
      <div class="empty-inline"><p>Задолженности нет.</p></div>
    <?php else: ?>
      <ul class="debtor-list">
        <?php foreach ($debtors as $cp): $limit = max(1, (int) $cp['credit_limit']); $pct = min(100, (int) round((int) $cp['debt'] / $limit * 100)); ?>
          <li>
            <div class="debtor-list__top">
              <a class="link-strong" href="/admin/orders?client=<?= e($cp['code']) ?>"><?= e($cp['name']) ?></a>
              <strong><?= format_money($cp['debt']) ?></strong>
            </div>
            <div class="kpi__bar<?= $pct >= 80 ? ' kpi__bar--danger' : '' ?>"><span style="width: <?= $pct ?>%"></span></div>
            <span class="debtor-list__sub">Лимит <?= format_money($cp['credit_limit']) ?> · <?= $pct ?>% использовано</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Состояние обмена</h2>
      <?php if ($isAdmin): ?><a class="card__link" href="/admin/sync">Мониторинг</a><?php endif; ?>
    </div>
    <dl class="detail-list">
      <div><dt>Статус</dt><dd><span class="badge <?= $sync['ok'] ? 'badge--green' : 'badge--red' ?>"><?= $sync['ok'] ? 'Работает' : 'Ошибка' ?></span></dd></div>
      <div><dt>Источник данных</dt><dd><?= $sync['mode'] === 'http' ? 'Реальная 1С (HTTP-сервис)' : 'Встроенный эмулятор 1С' ?></dd></div>
      <div><dt>Версия данных</dt><dd class="mono">#<?= (int) $sync['revision'] ?></dd></div>
      <div><dt>Последняя синхронизация</dt><dd><?= e(format_date_ru($sync['last_sync_at'], true)) ?></dd></div>
      <div><dt>Длительность</dt><dd><?= (int) $sync['last_sync_ms'] ?> мс</dd></div>
      <?php if ($sync['last_error'] !== ''): ?><div><dt>Ошибка</dt><dd class="text-danger"><?= e($sync['last_error']) ?></dd></div><?php endif; ?>
    </dl>
    <p class="card__note"><?= icon('sync') ?> Страницы сайта и кабинета опрашивают 1С каждые 2–3 секунды и обновляются автоматически.</p>
  </section>
</div>
