<?php
/** @var array $user */
/** @var array $finance */
/** @var array $sync */
$limit = max(1, (int) $finance['credit_limit']);
$debtPct = min(100, (int) round($finance['debt'] / $limit * 100));
?>
<div class="page-title">
  <div>
    <h1>Финансы и документы</h1>
    <p>Взаиморасчёты по договору с «ВольтСнаб» · задолженность, платежи и документы из 1С на <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/dealer/price-list.csv"><?= icon('download') ?> Прайс-лист CSV</a>
    <a class="btn btn--primary" href="/dealer/orders">Мои заказы <span class="btn__icon"><?= icon('arrow') ?></span></a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi">
    <span class="kpi__label">Задолженность</span>
    <strong class="kpi__value"><?= format_money($finance['debt']) ?></strong>
    <div class="kpi__bar"><span style="width: <?= $debtPct ?>%"></span></div>
    <span class="kpi__sub"><?= $debtPct ?>% от кредитного лимита</span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Кредитный лимит</span>
    <strong class="kpi__value"><?= format_money($finance['credit_limit']) ?></strong>
    <span class="kpi__sub">Установлен в 1С по договору</span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Доступный лимит</span>
    <strong class="kpi__value kpi__value--green"><?= format_money($finance['available']) ?></strong>
    <span class="kpi__sub">Можно заказать в отсрочку</span>
  </div>
  <div class="kpi">
    <span class="kpi__label">Заказано всего</span>
    <strong class="kpi__value"><?= format_money($finance['orders_total']) ?></strong>
    <span class="kpi__sub"><?= (int) $finance['orders_count'] ?> <?= plural((int) $finance['orders_count'], ['заказ', 'заказа', 'заказов']) ?> · оплачено <?= format_money($finance['orders_paid']) ?></span>
  </div>
</div>

<section class="card">
  <div class="card__head">
    <h2 class="card__title">Заказы с неполной оплатой</h2>
    <span class="card__sub">обновляются из 1С</span>
  </div>
  <?php if (!$finance['unpaid_orders']): ?>
    <div class="empty-inline">
      <p>Все заказы оплачены — задолженность по заказам отсутствует.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Заказ</th><th>Дата</th><th>Статус в 1С</th><th class="num">Сумма</th><th class="num">Оплачено</th><th class="num">Остаток</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($finance['unpaid_orders'] as $o): $sm = order_status_meta((string) $o['status']); $due = (int) $o['total'] - (int) $o['paid_amount']; ?>
            <tr>
              <td><a class="link-strong" href="/dealer/orders/<?= (int) $o['id'] ?>"><?= e($o['number']) ?></a></td>
              <td><?= e(format_date_ru($o['created_at'])) ?></td>
              <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td class="num"><?= format_money($o['total']) ?></td>
              <td class="num"><?= format_money($o['paid_amount']) ?></td>
              <td class="num"><strong class="text-danger"><?= format_money($due) ?></strong></td>
              <td class="num"><a class="table-link" href="/dealer/orders/<?= (int) $o['id'] ?>">Открыть</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<div class="two-col">
  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Платежи</h2>
      <span class="card__sub">поступления из 1С</span>
    </div>
    <?php if (!$finance['payments']): ?>
      <p class="muted">Платежей пока нет.</p>
    <?php else: ?>
      <ul class="mini-list">
        <?php foreach ($finance['payments'] as $pay): ?>
          <li class="mini-list__item">
            <div>
              <strong><?= format_money($pay['amount']) ?> <span class="mini-list__tag"><?= e($pay['document_no']) ?></span></strong>
              <span><?= e($pay['purpose']) ?><?= $pay['order_number'] ? ' · ' . e($pay['order_number']) : '' ?></span>
              <small><?= e(format_date_ru($pay['date'])) ?></small>
            </div>
            <span class="mini-list__ok"><?= icon('check') ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Документы</h2>
      <span class="card__sub">счета, УПД, накладные</span>
    </div>
    <?php if (!$finance['documents']): ?>
      <p class="muted">Документов пока нет.</p>
    <?php else: ?>
      <ul class="doc-list">
        <?php foreach ($finance['documents'] as $doc): $docOk = in_array($doc['status'], ['Оплачен', 'Подписан', 'Отгружен'], true); ?>
          <li class="doc-list__item">
            <span class="doc-list__icon"><?= icon($doc['type'] === 'invoice' ? 'file' : ($doc['type'] === 'updf' ? 'doc' : 'truck')) ?></span>
            <div class="doc-list__body">
              <strong><?= e(document_type_label((string) $doc['type'])) ?> № <?= e($doc['number']) ?></strong>
              <span><?= e(format_date_ru($doc['date'])) ?><?= $doc['order_number'] ? ' · заказ ' . e($doc['order_number']) : '' ?> · <?= format_money($doc['amount']) ?></span>
            </div>
            <span class="badge <?= $docOk ? 'badge--green' : 'badge--yellow' ?> badge--xs"><?= e($doc['status']) ?></span>
            <?php if ($doc['type'] === 'invoice' && !empty($doc['order_local_id'])): ?>
              <a class="table-link" href="/dealer/orders/<?= (int) $doc['order_local_id'] ?>/invoice" target="_blank" title="Открыть счёт на печать"><?= icon('printer') ?></a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
