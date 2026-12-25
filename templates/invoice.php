<?php
/** @var array $order */
$psMeta = payment_status_meta((string) $order['payment_status']);
$digits = preg_replace('/\D+/', '', (string) $order['number']) ?: (string) $order['id'];
$invoiceNumber = 'СЧ-' . str_pad($digits, 6, '0', STR_PAD_LEFT);
$invoiceDate = $order['documents'] ? $order['documents'][0]['date'] : $order['created_at'];
$vat = (int) round($order['total'] * 20 / 120);
$itemsCount = count($order['items']);
$qtyTotal = array_sum(array_map(fn ($it) => (int) $it['qty'], $order['items']));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Счёт <?= e($invoiceNumber) ?> · ВольтСнаб</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #EEF0EC; color: #10161C; font-family: "Segoe UI", Arial, sans-serif; font-size: 13px; line-height: 1.45; }
    .toolbar { max-width: 820px; margin: 18px auto 0; display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 0 8px; }
    .toolbar a, .toolbar button { font: inherit; font-size: 14px; padding: 9px 16px; border-radius: 8px; border: 1px solid #10161C; background: #fff; color: #10161C; text-decoration: none; cursor: pointer; }
    .toolbar button { background: #F2C200; border-color: #F2C200; font-weight: 600; }
    .sheet { max-width: 820px; margin: 14px auto 40px; background: #fff; padding: 42px 48px 36px; box-shadow: 0 12px 40px rgba(16,22,28,.12); }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; border-bottom: 2px solid #10161C; padding-bottom: 16px; }
    .brand { display: flex; align-items: center; gap: 12px; }
    .brand__mark { width: 40px; height: 40px; border-radius: 10px; background: #F2C200; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; }
    .brand strong { display: block; font-size: 19px; letter-spacing: .02em; }
    .brand small { color: #5C6670; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; }
    .requisites { text-align: right; color: #3C4650; font-size: 11.5px; line-height: 1.5; }
    h1 { font-size: 21px; margin: 26px 0 4px; }
    .sub { color: #5C6670; margin: 0 0 22px; }
    .bank { background: #F5F6F3; border-radius: 8px; padding: 12px 16px; font-size: 11.5px; color: #3C4650; margin-bottom: 20px; line-height: 1.6; }
    .bank b { color: #10161C; }
    .parties { display: flex; justify-content: space-between; gap: 24px; margin-bottom: 20px; }
    .parties div { flex: 1; }
    .parties span { display: block; color: #5C6670; font-size: 11px; margin-bottom: 3px; }
    .parties strong { font-size: 13.5px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th { background: #10161C; color: #fff; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; padding: 9px 10px; text-align: left; }
    td { padding: 9px 10px; border-bottom: 1px solid #DDE1DC; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .totals { margin-left: auto; width: 320px; margin-top: 12px; }
    .totals div { display: flex; justify-content: space-between; padding: 5px 0; }
    .totals .grand { border-top: 2px solid #10161C; margin-top: 4px; padding-top: 9px; font-weight: 700; font-size: 16px; }
    .stamp { display: inline-block; margin-top: 18px; padding: 5px 14px; border: 2px solid #1F8A5B; color: #1F8A5B; border-radius: 6px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; font-size: 12px; transform: rotate(-2deg); }
    .stamp--unpaid { border-color: #C2412F; color: #C2412F; }
    .signs { display: flex; justify-content: space-between; gap: 40px; margin-top: 44px; font-size: 12px; color: #3C4650; }
    .signs div { flex: 1; border-top: 1px solid #10161C; padding-top: 5px; }
    .foot { margin-top: 26px; color: #7A838C; font-size: 11px; text-align: center; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .sheet { box-shadow: none; margin: 0 auto; padding: 10mm 12mm; max-width: none; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <a href="/dealer/orders/<?= (int) $order['id'] ?>">← К заказу <?= e($order['number']) ?></a>
    <button type="button" onclick="window.print()">Печать / сохранить PDF</button>
  </div>

  <div class="sheet">
    <div class="head">
      <div class="brand">
        <span class="brand__mark">В</span>
        <div>
          <strong>ВОЛЬТСНАБ</strong>
          <small>электротехника оптом</small>
        </div>
      </div>
      <div class="requisites">
        ООО «ВольтСнаб» · ИНН 6659000000 · КПП 665901001<br>
        620014, г. Екатеринбург, ул. Электриков, 14, оф. 305<br>
        +7 (343) 210-44-18 · opt@volt-snab.ru
      </div>
    </div>

    <h1>Счёт на оплату № <?= e($invoiceNumber) ?> от <?= e(format_date($invoiceDate)) ?></h1>
    <p class="sub">Заказ <?= e($order['number']) ?> · <?= e(delivery_label((string) $order['delivery_method'])) ?></p>

    <div class="bank">
      <b>Банк получателя:</b> ПАО «Уральский банк» г. Екатеринбург · БИК 046577000<br>
      <b>Р/с:</b> 40702810000000001234 · <b>К/с:</b> 30101810100000000000<br>
      <b>Получатель:</b> ООО «ВольтСнаб», ИНН 6659000000, КПП 665901001
    </div>

    <div class="parties">
      <div>
        <span>Поставщик</span>
        <strong>ООО «ВольтСнаб», ИНН 6659000000, КПП 665901001</strong>
      </div>
      <div>
        <span>Покупатель</span>
        <strong><?= e($order['counterparty_name'] ?? '—') ?><?php if (!empty($order['cp_inn'])): ?>, ИНН <?= e($order['cp_inn']) ?><?php endif; ?><?php if (!empty($order['cp_kpp'])): ?>, КПП <?= e($order['cp_kpp']) ?><?php endif; ?></strong>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th style="width: 34px;">№</th>
          <th>Наименование товара</th>
          <th>Ед.</th>
          <th class="num">Кол-во</th>
          <th class="num">Цена, ₽</th>
          <th class="num">Сумма, ₽</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($order['items'] as $i => $item): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td>
              <strong><?= e($item['name']) ?></strong><br>
              <span style="color:#5C6670; font-size: 11.5px;">Артикул <?= e($item['article']) ?></span>
            </td>
            <td><?= e($item['unit']) ?></td>
            <td class="num"><?= (int) $item['qty'] ?></td>
            <td class="num"><?= number_format((int) $item['price'], 2, ',', ' ') ?></td>
            <td class="num"><?= number_format((int) $item['sum'], 2, ',', ' ') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="totals">
      <div><span>Итого по позициям:</span><span><?= $itemsCount ?> поз. / <?= $qtyTotal ?> ед.</span></div>
      <div><span>Сумма без НДС:</span><span><?= number_format($order['total'] - $vat, 2, ',', ' ') ?> ₽</span></div>
      <div><span>В том числе НДС 20%:</span><span><?= number_format($vat, 2, ',', ' ') ?> ₽</span></div>
      <div class="grand"><span>Всего к оплате:</span><span><?= number_format((int) $order['total'], 2, ',', ' ') ?> ₽</span></div>
    </div>

    <div>
      <span class="stamp<?= $order['payment_status'] === 'paid' ? '' : ' stamp--unpaid' ?>"><?= e($psMeta['label']) ?><?php if ($order['payment_status'] === 'partial'): ?>: <?= format_money((int) $order['paid_amount']) ?><?php endif; ?></span>
    </div>

    <div class="signs">
      <div>Руководитель ____________________ / Волков А. С. /</div>
      <div>Главный бухгалтер ____________________ / Соколова А. В. /</div>
    </div>

    <p class="foot">Демо-документ портала «ВольтСнаб». Реквизиты и подписи вымышлены.</p>
  </div>
</body>
</html>
