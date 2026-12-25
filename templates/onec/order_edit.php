<?php
/** @var array $order */
/** @var array $warehouses */
$sm = order_status_meta((string) $order['status']);
$pm = payment_status_meta((string) $order['payment_status']);
$remainder = max(0, (int) $order['total'] - (int) $order['paid_amount']);
?>
<div class="onec-back"><a class="onec-link" href="/1c/orders">← Заказы клиентов</a></div>

<div class="onec-page-head">
  <div>
    <h1>Заказ клиента <?= e($order['number']) ?> <span class="onec-badge onec-badge--<?= e($order['status']) ?>"><?= e($sm['label']) ?></span></h1>
    <p>Код в 1С: o<?= (int) $order['id'] ?> · <?= $order['source'] === 'site' ? 'создан на сайте' : 'создан в 1С' ?> · изменён <?= e(format_date($order['updated_at'], 'd.m.Y H:i')) ?></p>
  </div>
</div>

<div class="onec-order-layout">
  <div>
    <section class="onec-panel">
      <div class="onec-panel__head">
        <h2>Товары заказа</h2>
        <span class="onec-note-inline">цены по типу «<?= e(seed_catalog_data()['price_types'][$order['cp_price_type']] ?? $order['cp_price_type']) ?>»</span>
      </div>
      <table class="onec-table">
        <thead><tr><th style="width: 30px;">№</th><th>Наименование</th><th style="width: 54px;">Ед.</th><th class="num" style="width: 66px;">Кол-во</th><th class="num" style="width: 92px;">Цена</th><th class="num" style="width: 100px;">Сумма</th></tr></thead>
        <tbody>
          <?php foreach ($order['items'] as $i => $item): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= e($item['name']) ?></strong><br><small class="onec-cell-sub">Артикул <?= e($item['article']) ?></small></td>
              <td><?= e($item['unit']) ?></td>
              <td class="num"><?= (int) $item['qty'] ?></td>
              <td class="num"><?= format_money($item['price']) ?></td>
              <td class="num"><strong><?= format_money($item['sum']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="5" class="num"><strong>Итого</strong></td><td class="num"><strong><?= format_money($order['total']) ?></strong></td></tr>
          <tr><td colspan="5" class="num">Оплачено</td><td class="num"><?= format_money($order['paid_amount']) ?></td></tr>
          <?php if ($remainder > 0): ?><tr><td colspan="5" class="num onec-danger">Остаток к оплате</td><td class="num onec-danger"><strong><?= format_money($remainder) ?></strong></td></tr><?php endif; ?>
        </tfoot>
      </table>
    </section>

    <section class="onec-panel">
      <div class="onec-panel__head"><h2>История статусов</h2></div>
      <ul class="onec-history">
        <?php foreach ($order['history'] as $h): $hm = order_status_meta((string) $h['status']); ?>
          <li>
            <span class="onec-badge onec-badge--<?= e($h['status']) ?>"><?= e($hm['short']) ?></span>
            <span><?= e($h['comment']) ?></span>
            <time><?= e(format_date($h['created_at'], 'd.m.Y H:i')) ?></time>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <div>
    <section class="onec-panel">
      <div class="onec-panel__head"><h2>Статус заказа</h2></div>
      <form class="onec-inline-form" method="post" action="/1c/orders/<?= (int) $order['id'] ?>/status">
        <?= csrf_field() ?>
        <label for="order-status">Статус</label>
        <select class="onec-select" id="order-status" name="status">
          <?php foreach (order_statuses() as $code => $label): ?>
            <option value="<?= e($code) ?>" <?= $order['status'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="onec-btn onec-btn--primary" type="submit">Записать в 1С</button>
      </form>
      <p class="onec-note">При переводе в «Отгружен» 1С автоматически создаст УПД и товарную накладную, если их ещё нет. Дилер увидит новый статус и документы на сайте через 2–3 секунды.</p>
    </section>

    <section class="onec-panel">
      <div class="onec-panel__head"><h2>Оплата</h2></div>
      <dl class="onec-dl">
        <dt>Статус оплаты</dt><dd><span class="onec-badge onec-badge--pay-<?= e($order['payment_status']) ?>"><?= e($pm['label']) ?></span></dd>
        <dt>Сумма заказа</dt><dd><?= format_money($order['total']) ?></dd>
        <dt>Оплачено</dt><dd><?= format_money($order['paid_amount']) ?></dd>
        <dt>Остаток</dt><dd class="<?= $remainder > 0 ? 'onec-danger' : '' ?>"><?= format_money($remainder) ?></dd>
      </dl>
      <?php if ($remainder > 0): ?>
        <form method="post" action="/1c/orders/<?= (int) $order['id'] ?>/pay" class="onec-pay-form">
          <?= csrf_field() ?>
          <button class="onec-btn onec-btn--green" type="submit">Провести оплату <?= format_money($remainder) ?></button>
          <p class="onec-note">Создаст платёжное поступление, уменьшит задолженность контрагента «<?= e($order['counterparty_name']) ?>» на <?= format_money($remainder) ?> и пометит счёт оплаченным.</p>
        </form>
      <?php else: ?>
        <p class="onec-note">Заказ полностью оплачен.</p>
      <?php endif; ?>
    </section>

    <section class="onec-panel">
      <div class="onec-panel__head"><h2>Реквизиты заказа</h2></div>
      <dl class="onec-dl">
        <dt>Клиент</dt><dd><a class="onec-link" href="/1c/counterparties/<?= (int) $order['counterparty_id'] ?>"><?= e($order['counterparty_name']) ?></a></dd>
        <dt>Тип цен</dt><dd><?= e(seed_catalog_data()['price_types'][$order['cp_price_type']] ?? $order['cp_price_type']) ?></dd>
        <dt>Менеджер</dt><dd><?= e($order['cp_manager']) ?></dd>
        <dt>Способ получения</dt><dd><?= e(delivery_label((string) $order['delivery_method'])) ?></dd>
        <dt>Склад</dt><dd><?= e($warehouses[$order['warehouse_code']] ?? $order['warehouse_code']) ?></dd>
        <dt>Комментарий</dt><dd><?= $order['comment'] !== '' ? e($order['comment']) : '—' ?></dd>
        <dt>Создан</dt><dd><?= e(format_date($order['created_at'], 'd.m.Y H:i')) ?></dd>
        <dt>Источник</dt><dd><?= $order['source'] === 'site' ? 'Личный кабинет (сайт)' : '1С:УТ' ?></dd>
        <dt>Долг клиента</dt><dd><?= format_money($order['cp_debt']) ?> из лимита <?= format_money($order['cp_credit_limit']) ?></dd>
      </dl>
    </section>

    <?php if ($order['payments']): ?>
      <section class="onec-panel">
        <div class="onec-panel__head"><h2>Платежи</h2></div>
        <ul class="onec-simple-list">
          <?php foreach ($order['payments'] as $pay): ?>
            <li><strong><?= format_money($pay['amount']) ?></strong><span><?= e($pay['document_no']) ?> от <?= e(format_date($pay['date'])) ?></span><small><?= e($pay['purpose']) ?></small></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ($order['documents']): ?>
      <section class="onec-panel">
        <div class="onec-panel__head"><h2>Документы</h2></div>
        <ul class="onec-simple-list">
          <?php foreach ($order['documents'] as $doc): ?>
            <li><strong><?= e(document_type_short((string) $doc['type'])) ?> № <?= e($doc['number']) ?></strong><span><?= e(format_date($doc['date'])) ?> · <?= format_money($doc['amount']) ?></span><small><?= e($doc['status']) ?></small></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
  </div>
</div>
