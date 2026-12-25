<?php
/** @var array $user */
/** @var array $order */
/** @var array $sync */
/** @var string|null $onecUrl */
$sm = order_status_meta((string) $order['status']);
$pm = payment_status_meta((string) $order['payment_status']);
$whNames = warehouses_map();
$remainder = max(0, (int) $order['total'] - (int) $order['paid_amount']);
$history = $order['history'];
$lastHistoryId = $history ? count($history) - 1 : -1;
?>
<div class="back-row">
  <a class="back-link" href="/admin/orders"><?= icon('arrow_left') ?> Все заказы</a>
</div>

<div class="page-title">
  <div>
    <h1>Заказ <?= e($order['number']) ?> <span class="badge <?= e($sm['class']) ?> badge--lg"><?= e($sm['label']) ?></span></h1>
    <p><?= e($order['counterparty_name'] ?? '—') ?> · создан <?= e(format_date_ru($order['created_at'], true)) ?> · <?= (int) $order['is_site_order'] === 1 ? 'оформлен на сайте' : 'создан в 1С' ?></p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/admin/orders?client=<?= e($order['counterparty_code']) ?>">Заказы клиента</a>
    <?php if ($onecUrl): ?>
      <a class="btn btn--primary" href="<?= e($onecUrl) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Изменить в 1С</a>
    <?php endif; ?>
  </div>
</div>

<div class="notice-strip">
  <?= icon('sync') ?>
  <span>Статус, оплата и документы заказа меняются в 1С (эмулятор 1С:УТ). На сайте изменения появляются автоматически в течение 2–3 секунд.</span>
</div>

<div class="order-layout">
  <div class="order-main">
    <section class="card">
      <div class="card__head">
        <h2 class="card__title">Состав заказа</h2>
        <span class="card__sub"><?= count($order['items']) ?> <?= plural(count($order['items']), ['позиция', 'позиции', 'позиций']) ?> · цены по типу «<?= e(price_type_name((string) ($order['cp_price_type'] ?? 'opt'))) ?>»</span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>Товар</th><th class="num">Кол-во</th><th class="num">Цена</th><th class="num">Сумма</th></tr>
          </thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td>
                  <?php if (!empty($item['product_code'])): ?>
                    <a class="link-strong" href="/product/<?= e($item['product_code']) ?>" target="_blank"><?= e($item['name']) ?></a>
                  <?php else: ?>
                    <strong><?= e($item['name']) ?></strong>
                  <?php endif; ?>
                  <small class="cell-sub mono">Артикул <?= e($item['article']) ?></small>
                </td>
                <td class="num"><?= (int) $item['qty'] ?> <?= e($item['unit']) ?></td>
                <td class="num"><?= format_money($item['price']) ?></td>
                <td class="num"><strong><?= format_money($item['sum']) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <dl class="order-totals">
        <div><dt>Товары</dt><dd><?= format_money($order['total']) ?></dd></div>
        <div><dt>Оплачено</dt><dd><?= format_money($order['paid_amount']) ?> <span class="badge <?= e($pm['class']) ?> badge--xs"><?= e($pm['label']) ?></span></dd></div>
        <?php if ($remainder > 0 && $order['status'] !== 'canceled'): ?>
          <div class="order-totals__due"><dt>Остаток к оплате</dt><dd><?= format_money($remainder) ?></dd></div>
        <?php endif; ?>
        <div class="order-totals__grand"><dt>Итого по заказу</dt><dd><?= format_money($order['total']) ?></dd></div>
      </dl>
    </section>

    <section class="card">
      <div class="card__head">
        <h2 class="card__title">История статусов</h2>
        <span class="card__sub">из 1С</span>
      </div>
      <?php if (!$history): ?>
        <p class="muted">История появится после первого изменения статуса в 1С.</p>
      <?php else: ?>
        <ol class="timeline">
          <?php foreach ($history as $idx => $h): $meta = order_status_meta((string) $h['status']); $isLast = $idx === $lastHistoryId; ?>
            <li class="timeline__item<?= $isLast ? ' is-current' : '' ?>">
              <span class="timeline__dot timeline__dot--<?= e($h['status']) ?>" aria-hidden="true"></span>
              <div class="timeline__body">
                <strong><?= e($meta['label']) ?></strong>
                <?php if ($h['comment'] !== ''): ?><span><?= e($h['comment']) ?></span><?php endif; ?>
              </div>
              <time><?= e(format_date_ru($h['created_at'], true)) ?></time>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </div>

  <aside class="order-side">
    <section class="card">
      <div class="card__head">
        <h2 class="card__title">Клиент</h2>
        <a class="card__link" href="/admin/clients">Все клиенты</a>
      </div>
      <dl class="detail-list">
        <div><dt>Компания</dt><dd><strong><?= e($order['counterparty_name'] ?? '—') ?></strong></dd></div>
        <div><dt>ИНН / КПП</dt><dd class="mono"><?= e($order['cp_inn'] ?? '—') ?> / <?= e($order['cp_kpp'] ?? '—') ?></dd></div>
        <div><dt>Контакт</dt><dd><?= e($order['cp_phone'] ?? '—') ?><?= !empty($order['cp_email']) ? ' · ' . e($order['cp_email']) : '' ?></dd></div>
        <div><dt>Тип цен</dt><dd><span class="badge badge--yellow"><?= e(price_type_name((string) ($order['cp_price_type'] ?? 'opt'))) ?></span></dd></div>
        <div><dt>Менеджер</dt><dd><?= e($order['cp_manager'] ?? '—') ?></dd></div>
      </dl>
    </section>

    <section class="card">
      <div class="card__head"><h2 class="card__title">Детали заказа</h2></div>
      <dl class="detail-list">
        <div><dt>Способ получения</dt><dd><?= e(delivery_label((string) $order['delivery_method'])) ?></dd></div>
        <div><dt>Склад отгрузки</dt><dd><?= e($whNames[$order['warehouse_code']] ?? $order['warehouse_code']) ?></dd></div>
        <?php if ($order['comment'] !== ''): ?><div><dt>Комментарий</dt><dd><?= e($order['comment']) ?></dd></div><?php endif; ?>
        <div><dt>Изменён в 1С</dt><dd><?= e(format_date_ru($order['updated_at'], true)) ?></dd></div>
        <div><dt>Код в 1С</dt><dd class="mono"><?= e($order['code']) ?></dd></div>
      </dl>
    </section>

    <section class="card">
      <div class="card__head"><h2 class="card__title">Оплаты</h2></div>
      <?php if (!$order['payments']): ?>
        <p class="muted">Оплат нет. Проведите оплату в 1С — платёж появится здесь и в кабинете дилера.</p>
      <?php else: ?>
        <ul class="mini-list">
          <?php foreach ($order['payments'] as $pay): ?>
            <li class="mini-list__item">
              <div>
                <strong><?= format_money($pay['amount']) ?></strong>
                <span><?= e($pay['purpose']) ?></span>
                <small><?= e(format_date_ru($pay['date'])) ?> · <?= e($pay['document_no']) ?></small>
              </div>
              <span class="mini-list__ok"><?= icon('check') ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card__head"><h2 class="card__title">Документы</h2></div>
      <?php if (!$order['documents']): ?>
        <p class="muted">Документы формируются в 1С при выставлении счёта и отгрузке.</p>
      <?php else: ?>
        <ul class="doc-list">
          <?php foreach ($order['documents'] as $doc): $docOk = in_array($doc['status'], ['Оплачен', 'Подписан', 'Отгружен'], true); ?>
            <li class="doc-list__item">
              <span class="doc-list__icon"><?= icon($doc['type'] === 'invoice' ? 'file' : ($doc['type'] === 'updf' ? 'doc' : 'truck')) ?></span>
              <div class="doc-list__body">
                <strong><?= e(document_type_label((string) $doc['type'])) ?> № <?= e($doc['number']) ?></strong>
                <span><?= e(format_date_ru($doc['date'])) ?> · <?= format_money($doc['amount']) ?></span>
              </div>
              <span class="badge <?= $docOk ? 'badge--green' : 'badge--yellow' ?> badge--xs"><?= e($doc['status']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </aside>
</div>
