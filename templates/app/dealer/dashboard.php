<?php
/** @var array $user */
/** @var array $finance */
/** @var array $orders */
/** @var array $activeOrders */
/** @var int $activeOrdersCount */
/** @var int $ordersTotal */
/** @var array $feed */
/** @var int $cartCount */
/** @var array $sync */
/** @var string $priceType */
$cp = $finance['counterparty'];
$limit = max(1, (int) $finance['credit_limit']);
$debtPct = min(100, (int) round($finance['debt'] / $limit * 100));
$nameParts = preg_split('/\s+/u', trim((string) $user['full_name'])) ?: [];
$firstName = $nameParts[0] ?? (string) $user['full_name'];
$feedEmptyText = 'Пока изменений нет. Попросите менеджера изменить цену или остаток в 1С — событие появится здесь автоматически.';
?>
<div class="page-title">
  <div>
    <h1>Здравствуйте, <?= e($firstName) ?>!</h1>
    <p><?= e($cp['name'] ?? 'Ваша компания') ?> · тип цен «<?= e(price_type_name($priceType)) ?>» · данные из 1С на <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/dealer/price-list.csv"><?= icon('download') ?> Прайс-лист CSV</a>
    <a class="btn btn--primary" href="/catalog">Открыть каталог <span class="btn__icon"><?= icon('arrow') ?></span></a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi">
    <span class="kpi__label">Задолженность по договору</span>
    <strong class="kpi__value"><?= format_money($finance['debt']) ?></strong>
    <div class="kpi__bar"><span style="width: <?= $debtPct ?>%"></span></div>
    <span class="kpi__sub">Лимит <?= format_money($finance['credit_limit']) ?> · доступно <?= format_money($finance['available']) ?></span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Заказы в работе</span>
    <strong class="kpi__value"><?= (int) ($activeOrdersCount ?? count($activeOrders)) ?></strong>
    <span class="kpi__sub">Всего заказов: <?= (int) $ordersTotal ?> · <a href="/dealer/orders">смотреть все</a></span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Корзина</span>
    <strong class="kpi__value"><?= (int) $cartCount ?> <small><?= plural((int) $cartCount, ['ед.', 'ед.', 'ед.']) ?></small></strong>
    <span class="kpi__sub"><?= $cartCount > 0 ? '<a href="/dealer/cart">Перейти к оформлению</a>' : 'Добавьте товары из каталога' ?></span>
  </div>
  <div class="kpi kpi--sync">
    <span class="kpi__label">Обмен с 1С</span>
    <strong class="kpi__value kpi__value--sm"><?= $sync['ok'] ? 'На связи' : 'Нет связи' ?></strong>
    <span class="kpi__sub">Версия данных #<?= (int) $sync['revision'] ?> · обновлено <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></span>
  </div>
</div>

<div class="dash-grid">
  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Заказы в работе</h2>
      <a class="card__link" href="/dealer/orders">Все заказы</a>
    </div>
    <?php if (!$activeOrders): ?>
      <div class="empty-inline">
        <p>Активных заказов нет. Соберите новый заказ из каталога — он сразу появится в 1С.</p>
        <a class="btn btn--dark btn--sm" href="/catalog">В каталог</a>
      </div>
    <?php else: ?>
      <ul class="order-brief">
        <?php foreach ($activeOrders as $o): $sm = order_status_meta((string) $o['status']); $pm = payment_status_meta((string) $o['payment_status']); ?>
          <li>
            <a class="order-brief__main" href="/dealer/orders/<?= (int) $o['id'] ?>">
              <strong><?= e($o['number']) ?></strong>
              <span><?= e(format_date_ru($o['created_at'])) ?> · <?= (int) $o['items_count'] ?> <?= plural((int) $o['items_count'], ['позиция', 'позиции', 'позиций']) ?></span>
            </a>
            <div class="order-brief__meta">
              <span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span>
              <span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span>
            </div>
            <strong class="order-brief__sum"><?= format_money($o['total']) ?></strong>
          </li>
        <?php endforeach; ?>
      </ul>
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

<section class="card">
  <div class="card__head">
    <h2 class="card__title">Последние заказы</h2>
    <a class="card__link" href="/dealer/orders">Все заказы</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Номер</th><th>Дата</th><th>Позиций</th><th class="num">Сумма</th><th>Оплата</th><th>Статус в 1С</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): $sm = order_status_meta((string) $o['status']); $pm = payment_status_meta((string) $o['payment_status']); ?>
          <tr>
            <td><a class="link-strong" href="/dealer/orders/<?= (int) $o['id'] ?>"><?= e($o['number']) ?></a></td>
            <td><?= e(format_date_ru($o['created_at'])) ?></td>
            <td><?= (int) $o['items_count'] ?></td>
            <td class="num"><strong><?= format_money($o['total']) ?></strong></td>
            <td><span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
            <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
            <td class="num"><a class="table-link" href="/dealer/orders/<?= (int) $o['id'] ?>">Открыть</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
