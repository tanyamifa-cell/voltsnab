<?php
/** @var array $counterparties */
/** @var array $priceTypes */
?>
<div class="onec-page-head">
  <div>
    <h1>Контрагенты</h1>
    <p>Дилеры и оптовые покупатели · тип цен, кредитный лимит и задолженность · всего <?= count($counterparties) ?></p>
  </div>
</div>

<div class="onec-panel">
  <div class="onec-table-wrap">
    <table class="onec-table">
      <thead>
        <tr>
          <th>Наименование</th>
          <th style="width: 108px;">ИНН / КПП</th>
          <th style="width: 110px;">Тип цен</th>
          <th class="num" style="width: 110px;">Кредитный лимит</th>
          <th class="num" style="width: 110px;">Задолженность</th>
          <th style="width: 96px;">Заказы</th>
          <th style="width: 150px;">Менеджер</th>
          <th style="width: 78px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($counterparties as $cp): $over = (int) $cp['debt'] > (int) $cp['credit_limit']; ?>
          <tr>
            <td>
              <a class="onec-link" href="/1c/counterparties/<?= (int) $cp['id'] ?>"><strong><?= e($cp['name']) ?></strong></a>
              <small class="onec-cell-sub"><?= e($cp['contact_name']) ?> · <?= e($cp['phone']) ?> · <?= e($cp['email']) ?></small>
            </td>
            <td class="mono"><?= e($cp['inn']) ?><br><small class="onec-cell-sub"><?= e($cp['kpp']) ?></small></td>
            <td><span class="onec-tag onec-tag--<?= e($cp['price_type']) ?>"><?= e($priceTypes[$cp['price_type']] ?? $cp['price_type']) ?></span></td>
            <td class="num"><?= format_money($cp['credit_limit']) ?></td>
            <td class="num <?= $over ? 'onec-danger' : '' ?>"><strong><?= format_money($cp['debt']) ?></strong><?php if ($over): ?><br><small>превышен лимит</small><?php endif; ?></td>
            <td><?= (int) $cp['orders_count'] ?> шт.<br><small class="onec-cell-sub"><?= format_money($cp['orders_total']) ?></small></td>
            <td><?= e($cp['manager']) ?></td>
            <td><a class="onec-btn onec-btn--xs" href="/1c/counterparties/<?= (int) $cp['id'] ?>">Открыть</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="onec-note onec-note--block">Тип цен определяет, какие цены видит дилер в личном кабинете. Изменение типа цен, лимита или задолженности сразу отражается на сайте.</p>
