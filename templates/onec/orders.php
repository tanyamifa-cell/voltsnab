<?php
/** @var array $orders */
/** @var string $status */
/** @var string $q */
?>
<div class="onec-page-head">
  <div>
    <h1>Заказы клиентов</h1>
    <p>Документы «Заказ клиента» · показано <?= count($orders) ?> · заказы с сайта создаются здесь автоматически</p>
  </div>
  <div class="onec-page-head__actions">
    <a class="onec-btn" href="/1c/orders">Все заказы</a>
  </div>
</div>

<div class="onec-panel">
  <form class="onec-toolbar" method="get" action="/1c/orders">
    <label for="onec-orders-q">Поиск:</label>
    <input class="onec-input" id="onec-orders-q" type="search" name="q" value="<?= e($q) ?>" placeholder="номер, клиент или комментарий">
    <label for="onec-orders-status">Статус:</label>
    <select class="onec-select" id="onec-orders-status" name="status">
      <option value="">все</option>
      <?php foreach (order_statuses() as $code => $label): ?>
        <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="onec-btn" type="submit">Показать</button>
    <?php if ($q !== '' || $status !== ''): ?><a class="onec-link" href="/1c/orders">Сбросить</a><?php endif; ?>
  </form>

  <div class="onec-table-wrap">
    <table class="onec-table">
      <thead>
        <tr>
          <th style="width: 112px;">Номер</th>
          <th>Клиент</th>
          <th style="width: 112px;">Создан</th>
          <th class="num" style="width: 66px;">Позиций</th>
          <th class="num" style="width: 104px;">Сумма</th>
          <th style="width: 124px;">Оплата</th>
          <th style="width: 132px;">Статус</th>
          <th style="width: 78px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): $sm = order_status_meta((string) $o['status']); $pm = payment_status_meta((string) $o['payment_status']); ?>
          <tr>
            <td>
              <a class="onec-link" href="/1c/orders/<?= (int) $o['id'] ?>"><strong><?= e($o['number']) ?></strong></a>
              <?php if ($o['source'] === 'site'): ?><br><span class="onec-tag onec-tag--blue">с сайта</span><?php endif; ?>
            </td>
            <td><?= e($o['counterparty_name']) ?><?php if ($o['comment'] !== ''): ?><br><small class="onec-cell-sub"><?= e($o['comment']) ?></small><?php endif; ?></td>
            <td class="onec-date"><?= e(format_date($o['created_at'], 'd.m.Y H:i')) ?></td>
            <td class="num"><?= (int) $o['items_count'] ?></td>
            <td class="num"><strong><?= format_money($o['total']) ?></strong></td>
            <td><span class="onec-badge onec-badge--pay-<?= e($o['payment_status']) ?>"><?= e($pm['label']) ?></span></td>
            <td><span class="onec-badge onec-badge--<?= e($o['status']) ?>"><?= e($sm['label']) ?></span></td>
            <td><a class="onec-btn onec-btn--xs" href="/1c/orders/<?= (int) $o['id'] ?>">Открыть</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
          <tr><td colspan="8" class="onec-empty">Заказы не найдены. <a class="onec-link" href="/1c/orders">Сбросить фильтр</a></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
