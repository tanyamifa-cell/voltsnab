<?php
/** @var array $products */
/** @var string $q */
/** @var array $stats */
$priceTypeNames = seed_catalog_data()['price_types'];
$warehouseNames = seed_catalog_data()['warehouses'];
?>
<div class="onec-page-head">
  <div>
    <h1>Номенклатура</h1>
    <p>Справочник товаров, цены по типам и остатки по складам · показано <?= count($products) ?> из <?= (int) $stats['products'] ?></p>
  </div>
  <div class="onec-page-head__actions">
    <a class="onec-btn onec-btn--primary" href="/1c/products/new">+ Добавить позицию</a>
  </div>
</div>

<div class="onec-panel">
  <form class="onec-toolbar" method="get" action="/1c/products">
    <label for="onec-products-q">Поиск:</label>
    <input class="onec-input" id="onec-products-q" type="search" name="q" value="<?= e($q) ?>" placeholder="артикул, название или бренд">
    <button class="onec-btn" type="submit">Найти</button>
    <?php if ($q !== ''): ?><a class="onec-link" href="/1c/products">Сбросить</a><?php endif; ?>
    <span class="onec-toolbar__spacer"></span>
    <span class="onec-note-inline">Изменения сохраняются в 1С и автоматически попадают на сайт</span>
  </form>

  <div class="onec-table-wrap">
    <table class="onec-table onec-table--products">
      <thead>
        <tr>
          <th style="width: 86px;">Артикул</th>
          <th>Наименование</th>
          <th style="width: 54px;">Ед.</th>
          <?php foreach ($priceTypeNames as $typeName): ?><th class="num" style="width: 82px;"><?= e($typeName) ?></th><?php endforeach; ?>
          <?php foreach ($warehouseNames as $whName): ?><th class="num" style="width: 70px;" title="<?= e($whName) ?>"><?= e(mb_substr(preg_replace('/^Склад\s*/u', '', $whName), 0, 12)) ?></th><?php endforeach; ?>
          <th style="width: 74px;">Статус</th>
          <th style="width: 112px;">Изменён</th>
          <th style="width: 70px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr class="<?= (int) $p['is_active'] === 0 ? 'is-muted' : '' ?>">
            <td class="mono"><a class="onec-link" href="/1c/products/<?= (int) $p['id'] ?>"><?= e($p['article']) ?></a></td>
            <td>
              <strong><?= e($p['name']) ?></strong>
              <small class="onec-cell-sub"><?= e($p['brand']) ?> · <?= e($p['category_name']) ?></small>
            </td>
            <td><?= e($p['unit']) ?></td>
            <?php foreach (array_keys($priceTypeNames) as $typeCode): ?>
              <td class="num"><?= isset($p['prices'][$typeCode]) ? number_format((int) $p['prices'][$typeCode], 0, ',', ' ') : '—' ?></td>
            <?php endforeach; ?>
            <?php foreach (array_keys($warehouseNames) as $whCode): $qty = (int) ($p['stocks'][$whCode] ?? 0); ?>
              <td class="num <?= $qty === 0 ? 'onec-zero' : '' ?>"><?= $qty ?></td>
            <?php endforeach; ?>
            <td>
              <?php if ((int) $p['is_active'] === 1): ?><span class="onec-tag onec-tag--green">Активна</span><?php else: ?><span class="onec-tag onec-tag--gray">Снята</span><?php endif; ?>
            </td>
            <td class="onec-date"><?= e(format_date($p['updated_at'])) ?> <?= e(format_date($p['updated_at'], 'H:i')) ?></td>
            <td><a class="onec-btn onec-btn--xs" href="/1c/products/<?= (int) $p['id'] ?>">Открыть</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?>
          <tr><td colspan="14" class="onec-empty">Ничего не найдено. <a class="onec-link" href="/1c/products">Сбросить поиск</a></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
