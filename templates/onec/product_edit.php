<?php
/** @var array|null $product */
/** @var int $productId */
/** @var array $categories */
/** @var array $priceTypes */
/** @var array $warehouseList */
/** @var array $old */
$isNew = $productId === 0;
$hasOld = !empty($old);
$form = [
    'article' => $hasOld ? (string) ($old['article'] ?? '') : (string) ($product['article'] ?? ''),
    'name' => $hasOld ? (string) ($old['name'] ?? '') : (string) ($product['name'] ?? ''),
    'brand' => $hasOld ? (string) ($old['brand'] ?? '') : (string) ($product['brand'] ?? ''),
    'category_id' => $hasOld ? (int) ($old['category_id'] ?? 1) : (int) ($product['category_id'] ?? 1),
    'unit' => $hasOld ? (string) ($old['unit'] ?? 'шт') : (string) ($product['unit'] ?? 'шт'),
    'short_desc' => $hasOld ? (string) ($old['short_desc'] ?? '') : (string) ($product['short_desc'] ?? ''),
    'description' => $hasOld ? (string) ($old['description'] ?? '') : (string) ($product['description'] ?? ''),
    'lead_days' => $hasOld ? (int) ($old['lead_days'] ?? 5) : (int) ($product['lead_days'] ?? 5),
    'is_active' => $hasOld ? (int) ($old['is_active'] ?? 0) : (int) ($product['is_active'] ?? 1),
];
$prices = $hasOld ? ($old['prices'] ?? []) : ($product['prices'] ?? []);
$stocks = $hasOld ? ($old['stocks'] ?? []) : ($product['stocks'] ?? []);
?>
<div class="onec-back"><a class="onec-link" href="/1c/products">← Номенклатура</a></div>

<div class="onec-page-head">
  <div>
    <h1><?= $isNew ? 'Новая номенклатура' : 'Номенклатура: ' . e($form['article']) ?></h1>
    <p><?= $isNew ? 'Заполните карточку — позиция сразу появится в 1С и на сайте' : 'Код в 1С: p' . (int) $productId . ' · изменена ' . e(format_date($product['updated_at'] ?? '', 'd.m.Y H:i')) ?></p>
  </div>
  <div class="onec-page-head__actions">
    <?php if (!$isNew): ?>
      <a class="onec-btn" href="/product/p<?= (int) $productId ?>" target="_blank">Карточка на сайте</a>
    <?php endif; ?>
    <a class="onec-btn" href="/1c/products">К списку</a>
  </div>
</div>

<form method="post" action="/1c/products/save" class="onec-form">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $productId ?>">

  <section class="onec-panel">
    <div class="onec-panel__head"><h2>Основные сведения</h2></div>
    <div class="onec-form-grid">
      <div class="onec-field">
        <label for="np-article">Артикул *</label>
        <input class="onec-input" id="np-article" name="article" value="<?= e($form['article']) ?>" maxlength="60" required>
      </div>
      <div class="onec-field">
        <label for="np-brand">Бренд</label>
        <input class="onec-input" id="np-brand" name="brand" value="<?= e($form['brand']) ?>" maxlength="80">
      </div>
      <div class="onec-field onec-field--full">
        <label for="np-name">Наименование *</label>
        <input class="onec-input" id="np-name" name="name" value="<?= e($form['name']) ?>" maxlength="200" required>
      </div>
      <div class="onec-field">
        <label for="np-category">Категория</label>
        <select class="onec-select" id="np-category" name="category_id">
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="onec-field">
        <label for="np-unit">Единица измерения</label>
        <input class="onec-input" id="np-unit" name="unit" value="<?= e($form['unit']) ?>" maxlength="20" list="onec-units">
        <datalist id="onec-units"><option value="шт"><option value="бухта"><option value="м"><option value="упак"><option value="компл"></datalist>
      </div>
      <div class="onec-field">
        <label for="np-lead">Срок поставки под заказ, дней</label>
        <input class="onec-input" id="np-lead" type="number" name="lead_days" value="<?= (int) $form['lead_days'] ?>" min="0" max="365">
      </div>
      <div class="onec-field onec-field--check">
        <label class="onec-check"><input type="checkbox" name="is_active" value="1" <?= $form['is_active'] === 1 ? 'checked' : '' ?>> <span>Позиция активна (показывать на сайте)</span></label>
      </div>
      <div class="onec-field onec-field--full">
        <label for="np-short">Краткое описание (для карточки и поиска)</label>
        <input class="onec-input" id="np-short" name="short_desc" value="<?= e($form['short_desc']) ?>" maxlength="300">
      </div>
      <div class="onec-field onec-field--full">
        <label for="np-desc">Полное описание</label>
        <textarea class="onec-textarea" id="np-desc" name="description" rows="5" maxlength="2000"><?= e($form['description']) ?></textarea>
      </div>
    </div>
  </section>

  <div class="onec-two-col">
    <section class="onec-panel">
      <div class="onec-panel__head"><h2>Цены по типам цен, ₽</h2></div>
      <div class="onec-form-grid onec-form-grid--three">
        <?php foreach ($priceTypes as $typeCode => $typeName): ?>
          <div class="onec-field">
            <label for="np-price-<?= e($typeCode) ?>"><?= e($typeName) ?></label>
            <input class="onec-input onec-input--num" id="np-price-<?= e($typeCode) ?>" type="number" name="price_<?= e($typeCode) ?>" value="<?= (int) ($prices[$typeCode] ?? 0) ?>" min="0" step="1" required>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="onec-note">Цены «Дилер» и «Партнёр» видны дилерам с соответствующим типом цен из 1С. «Базовая оптовая» показывается гостям как «от …».</p>
    </section>

    <section class="onec-panel">
      <div class="onec-panel__head"><h2>Остатки на складах, <?= e($form['unit']) ?></h2></div>
      <div class="onec-form-grid">
        <?php foreach ($warehouseList as $whCode => $whName): ?>
          <div class="onec-field">
            <label for="np-stock-<?= e($whCode) ?>"><?= e($whName) ?></label>
            <input class="onec-input onec-input--num" id="np-stock-<?= e($whCode) ?>" type="number" name="stock_<?= e($whCode) ?>" value="<?= (int) ($stocks[$whCode] ?? 0) ?>" min="0" step="1" required>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="onec-note">0 на всех складах — на сайте позиция получит статус «Под заказ» и срок поставки из поля выше.</p>
    </section>
  </div>

  <div class="onec-form-actions">
    <button class="onec-btn onec-btn--primary onec-btn--lg" type="submit"><?= $isNew ? 'Создать позицию в 1С' : 'Записать изменения в 1С' ?></button>
    <a class="onec-btn" href="/1c/products">Отмена</a>
    <span class="onec-note">После записи сайт обновится автоматически в течение 2–3 секунд.</span>
  </div>
</form>
