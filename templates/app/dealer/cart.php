<?php
/** @var array $user */
/** @var array $cart */
/** @var array $warehouses */
/** @var array $old */
/** @var array|null $cp */
$oldDelivery = (string) ($old['delivery_method'] ?? 'pickup');
$oldWarehouse = (string) ($old['warehouse_code'] ?? 'main');
$oldComment = (string) ($old['comment'] ?? '');
?>
<div class="page-title">
  <div>
    <h1>Корзина</h1>
    <p><?= (int) $cart['positions'] ?> <?= plural((int) $cart['positions'], ['позиция', 'позиции', 'позиций']) ?> · цены по типу «<?= e($cart['price_type_name']) ?>» из 1С</p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/catalog"><?= icon('arrow_left') ?> Продолжить покупки</a>
  </div>
</div>

<?php if (!$cart['items']): ?>
  <div class="card">
    <div class="empty-state">
      <span class="empty-state__icon"><?= icon('cart') ?></span>
      <h2>Корзина пуста</h2>
      <p>Добавьте товары из каталога — цены и остатки подставятся по вашему типу цен из 1С.</p>
      <a class="btn btn--primary btn--lg" href="/catalog">Перейти в каталог <span class="btn__icon"><?= icon('arrow') ?></span></a>
    </div>
  </div>
<?php else: ?>
  <form class="cart-layout" id="checkout-form" method="post" action="/dealer/cart/checkout" data-sync-guard data-cart-form>
    <?= csrf_field() ?>
    <section class="card cart-items">
      <div class="card__head">
        <h2 class="card__title">Товары в заказе</h2>
        <span class="card__sub">Количество можно изменить прямо здесь</span>
      </div>
      <div class="cart-items__list">
        <?php foreach ($cart['items'] as $item): $st = $item['stock_meta']; ?>
          <div class="cart-item" data-cart-item data-price="<?= (int) $item['price'] ?>">
            <a class="cart-item__art" href="/product/<?= e($item['product_code']) ?>" aria-label="<?= e($item['name']) ?>">
              <?= product_art((string) $item['category_slug']) ?>
            </a>
            <div class="cart-item__info">
              <div class="cart-item__meta"><span><?= e($item['brand']) ?></span><span class="mono"><?= e($item['article']) ?></span></div>
              <a class="cart-item__name" href="/product/<?= e($item['product_code']) ?>"><?= e($item['name']) ?></a>
              <span class="stock-line stock-line--sm <?= e($st['class']) ?>">
                <span class="stock-line__dot" aria-hidden="true"></span>
                <strong><?= e($st['label']) ?></strong>
                <span class="stock-line__hint"><?= e($st['hint']) ?></span>
              </span>
            </div>
            <div class="cart-item__price">
              <small>за 1 <?= e($item['unit']) ?></small>
              <strong><?= format_money($item['price']) ?></strong>
            </div>
            <div class="cart-item__qty">
              <label class="sr-only" for="ci-<?= e($item['product_code']) ?>">Количество, <?= e($item['unit']) ?></label>
              <input class="input input--qty" id="ci-<?= e($item['product_code']) ?>" type="number" name="qty[<?= e($item['product_code']) ?>]" value="<?= (int) $item['qty'] ?>" min="1" max="9999" inputmode="numeric" data-qty>
              <span><?= e($item['unit']) ?></span>
            </div>
            <div class="cart-item__sum">
              <strong data-row-sum><?= format_money($item['sum']) ?></strong>
            </div>
            <button class="icon-btn icon-btn--danger" type="submit" formaction="/dealer/cart/remove" formnovalidate name="product_code" value="<?= e($item['product_code']) ?>" aria-label="Удалить позицию из корзины" title="Удалить из корзины"><?= icon('trash') ?></button>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="cart-items__foot">
        <button class="btn btn--ghost btn--sm" type="submit" formaction="/dealer/cart/update" formnovalidate>Пересчитать корзину</button>
        <button class="btn btn--ghost btn--sm btn--danger-text" type="submit" formaction="/dealer/cart/clear" formnovalidate data-confirm="Очистить корзину полностью?"><?= icon('trash') ?> Очистить корзину</button>
      </div>
    </section>

    <aside class="card cart-summary">
      <h2 class="card__title">Оформление заказа</h2>
      <dl class="cart-summary__totals">
        <div><dt>Позиций</dt><dd><?= (int) $cart['positions'] ?></dd></div>
        <div><dt>Единиц товара</dt><dd data-cart-units><?= (int) $cart['units'] ?></dd></div>
        <div><dt>Тип цен</dt><dd><span class="badge badge--yellow"><?= e($cart['price_type_name']) ?></span></dd></div>
        <div class="cart-summary__grand"><dt>Итого</dt><dd data-cart-subtotal><?= format_money($cart['subtotal']) ?></dd></div>
        <div class="cart-summary__vat"><dt>В том числе НДС 20%</dt><dd data-cart-vat><?= format_money((int) round($cart['subtotal'] * 20 / 120)) ?></dd></div>
      </dl>

      <fieldset class="field">
        <legend>Способ получения</legend>
        <div class="radio-cards">
          <label class="radio-card">
            <input type="radio" name="delivery_method" value="pickup" <?= $oldDelivery !== 'delivery' ? 'checked' : '' ?>>
            <span class="radio-card__ui">
              <strong><?= icon('warehouse') ?> Самовывоз</strong>
              <small>со склада в Екатеринбурге</small>
            </span>
          </label>
          <label class="radio-card">
            <input type="radio" name="delivery_method" value="delivery" <?= $oldDelivery === 'delivery' ? 'checked' : '' ?>>
            <span class="radio-card__ui">
              <strong><?= icon('truck') ?> Доставка</strong>
              <small>до объекта по городу и области</small>
            </span>
          </label>
        </div>
      </fieldset>

      <div class="field">
        <label for="checkout-warehouse">Склад отгрузки</label>
        <select class="select" id="checkout-warehouse" name="warehouse_code">
          <?php foreach ($warehouses as $whCode => $whName): ?>
            <option value="<?= e($whCode) ?>" <?= $oldWarehouse === $whCode ? 'selected' : '' ?>><?= e($whName) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="checkout-comment">Комментарий к заказу</label>
        <textarea class="textarea" id="checkout-comment" name="comment" rows="3" maxlength="300" placeholder="Номер объекта, пожелания по доставке или упаковке"><?= e($oldComment) ?></textarea>
      </div>

      <?php if ($cp): ?>
        <p class="cart-summary__note"><?= icon('shield') ?> Заказ увеличит задолженность по договору на сумму заказа. Текущий лимит: <strong><?= format_money((int) $cp['credit_limit']) ?></strong>, доступно: <strong><?= format_money(max(0, (int) $cp['credit_limit'] - (int) $cp['debt'])) ?></strong>.</p>
      <?php endif; ?>

      <button class="btn btn--primary btn--lg btn--block" type="submit">Оформить заказ в 1С <span class="btn__icon"><?= icon('arrow') ?></span></button>
      <p class="cart-summary__hint">Заказ создаётся в 1С как «Заказ клиента». Цены пересчитает 1С по вашему типу цен, номер и статус появятся сразу после оформления.</p>
    </aside>
  </form>
<?php endif; ?>
