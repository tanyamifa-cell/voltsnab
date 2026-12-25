<?php
/** @var array $cp */
/** @var array $priceTypes */
/** @var array $old */
$hasOld = !empty($old);
$form = [
    'name' => $hasOld ? (string) ($old['name'] ?? '') : (string) $cp['name'],
    'inn' => $hasOld ? (string) ($old['inn'] ?? '') : (string) $cp['inn'],
    'kpp' => $hasOld ? (string) ($old['kpp'] ?? '') : (string) $cp['kpp'],
    'contact_name' => $hasOld ? (string) ($old['contact_name'] ?? '') : (string) $cp['contact_name'],
    'phone' => $hasOld ? (string) ($old['phone'] ?? '') : (string) $cp['phone'],
    'email' => $hasOld ? (string) ($old['email'] ?? '') : (string) $cp['email'],
    'price_type' => $hasOld ? (string) ($old['price_type'] ?? 'opt') : (string) $cp['price_type'],
    'credit_limit' => $hasOld ? (int) ($old['credit_limit'] ?? 0) : (int) $cp['credit_limit'],
    'debt' => $hasOld ? (int) ($old['debt'] ?? 0) : (int) $cp['debt'],
    'manager' => $hasOld ? (string) ($old['manager'] ?? '') : (string) $cp['manager'],
];
?>
<div class="onec-back"><a class="onec-link" href="/1c/counterparties">← Контрагенты</a></div>

<div class="onec-page-head">
  <div>
    <h1>Контрагент: <?= e($form['name']) ?></h1>
    <p>Код в 1С: cp<?= (int) $cp['id'] ?> · изменён <?= e(format_date($cp['updated_at'], 'd.m.Y H:i')) ?></p>
  </div>
  <div class="onec-page-head__actions">
    <a class="onec-btn" href="/admin/orders?client=cp<?= (int) $cp['id'] ?>" target="_blank">Заказы клиента на сайте</a>
    <a class="onec-btn" href="/1c/counterparties">К списку</a>
  </div>
</div>

<form method="post" action="/1c/counterparties/save" class="onec-form">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $cp['id'] ?>">

  <section class="onec-panel">
    <div class="onec-panel__head"><h2>Реквизиты и контакты</h2></div>
    <div class="onec-form-grid">
      <div class="onec-field onec-field--full">
        <label for="cp-name">Наименование *</label>
        <input class="onec-input" id="cp-name" name="name" value="<?= e($form['name']) ?>" maxlength="200" required>
      </div>
      <div class="onec-field">
        <label for="cp-inn">ИНН</label>
        <input class="onec-input" id="cp-inn" name="inn" value="<?= e($form['inn']) ?>" maxlength="20">
      </div>
      <div class="onec-field">
        <label for="cp-kpp">КПП</label>
        <input class="onec-input" id="cp-kpp" name="kpp" value="<?= e($form['kpp']) ?>" maxlength="20">
      </div>
      <div class="onec-field">
        <label for="cp-contact">Контактное лицо</label>
        <input class="onec-input" id="cp-contact" name="contact_name" value="<?= e($form['contact_name']) ?>" maxlength="120">
      </div>
      <div class="onec-field">
        <label for="cp-phone">Телефон</label>
        <input class="onec-input" id="cp-phone" name="phone" value="<?= e($form['phone']) ?>" maxlength="40">
      </div>
      <div class="onec-field">
        <label for="cp-email">Email</label>
        <input class="onec-input" id="cp-email" type="email" name="email" value="<?= e($form['email']) ?>" maxlength="120">
      </div>
      <div class="onec-field">
        <label for="cp-manager">Менеджер</label>
        <input class="onec-input" id="cp-manager" name="manager" value="<?= e($form['manager']) ?>" maxlength="120">
      </div>
    </div>
  </section>

  <section class="onec-panel">
    <div class="onec-panel__head"><h2>Условия работы и взаиморасчёты</h2></div>
    <div class="onec-form-grid onec-form-grid--three">
      <div class="onec-field">
        <label for="cp-price-type">Тип цен</label>
        <select class="onec-select" id="cp-price-type" name="price_type">
          <?php foreach ($priceTypes as $code => $name): ?>
            <option value="<?= e($code) ?>" <?= $form['price_type'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="onec-field">
        <label for="cp-limit">Кредитный лимит, ₽</label>
        <input class="onec-input onec-input--num" id="cp-limit" type="number" name="credit_limit" value="<?= (int) $form['credit_limit'] ?>" min="0" step="1000">
      </div>
      <div class="onec-field">
        <label for="cp-debt">Задолженность, ₽</label>
        <input class="onec-input onec-input--num" id="cp-debt" type="number" name="debt" value="<?= (int) $form['debt'] ?>" min="0" step="1000">
      </div>
    </div>
    <p class="onec-note">Смена типа цен мгновенно пересчитает все цены в кабинете дилера на сайте. Задолженность и лимит видны в разделе «Финансы».</p>
  </section>

  <div class="onec-form-actions">
    <button class="onec-btn onec-btn--primary onec-btn--lg" type="submit">Записать изменения в 1С</button>
    <a class="onec-btn" href="/1c/counterparties">Отмена</a>
    <span class="onec-note">Сайт подхватит изменения автоматически.</span>
  </div>
</form>
