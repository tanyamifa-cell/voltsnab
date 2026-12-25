<?php
/** @var array $entries */
/** @var int $revision */
$entityLabels = [
    'product' => 'Номенклатура',
    'price' => 'Номенклатура · цены',
    'stock' => 'Номенклатура · остатки',
    'counterparty' => 'Контрагенты',
    'order' => 'Заказы клиентов',
    'payment' => 'Оплаты',
];
?>
<div class="onec-page-head">
  <div>
    <h1>Журнал изменений</h1>
    <p>Каждая запись увеличивает версию данных · текущая версия <strong>#<?= (int) $revision ?></strong></p>
  </div>
  <div class="onec-page-head__actions">
    <a class="onec-btn" href="/1c/api/snapshot" target="_blank">JSON-снимок для сайта</a>
  </div>
</div>

<div class="onec-panel">
  <div class="onec-table-wrap">
    <table class="onec-table">
      <thead>
        <tr><th style="width: 58px;">Версия</th><th style="width: 140px;">Когда</th><th style="width: 170px;">Раздел</th><th>Изменение</th><th style="width: 78px;"></th></tr>
      </thead>
      <tbody>
        <?php foreach ($entries as $entry):
            $link = null;
            if (preg_match('/^o(\d+)$/', (string) $entry['entity_code'], $mm)) { $link = '/1c/orders/' . $mm[1]; }
            elseif (preg_match('/^p(\d+)$/', (string) $entry['entity_code'], $mm)) { $link = '/1c/products/' . $mm[1]; }
            elseif (preg_match('/^cp(\d+)$/', (string) $entry['entity_code'], $mm)) { $link = '/1c/counterparties/' . $mm[1]; }
        ?>
          <tr>
            <td class="mono"><strong>#<?= (int) $entry['id'] ?></strong></td>
            <td class="onec-date"><?= e(format_date($entry['created_at'], 'd.m.Y H:i:s')) ?></td>
            <td><?= e($entityLabels[$entry['entity']] ?? $entry['entity']) ?></td>
            <td>
              <strong><?= e($entry['title']) ?></strong>
              <?php if ($entry['detail'] !== ''): ?><br><small class="onec-cell-sub"><?= e($entry['detail']) ?></small><?php endif; ?>
            </td>
            <td><?php if ($link): ?><a class="onec-btn onec-btn--xs" href="<?= e($link) ?>">Открыть</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="onec-note onec-note--block">Сайт сравнивает версию снимка со своей и забирает только изменения, начиная с новой версии. Поэтому правки в 1С доходят до каталога, кабинета дилера и панели менеджера за 2–3 секунды.</p>
