<?php
/** @var array $p */
/** @var array|null $user */
$isDealerCard = $user && $user['role'] === 'dealer';
$cardPriceType = effective_price_type($user);
$cardStock = stock_meta((int) $p['total_qty'], (int) $p['lead_days']);
$cardReturnTo = $_SERVER['REQUEST_URI'] ?? '/catalog';
$cardMyPrice = (int) $p['my_price'];
$cardOptPrice = (int) $p['opt_price'];
?>
<article class="pcard">
  <a class="pcard__art" href="/product/<?= e($p['code']) ?>" aria-label="<?= e($p['name']) ?>">
    <?= product_art((string) $p['category_slug']) ?>
    <span class="pcard__brand"><?= e($p['brand']) ?></span>
    <?php if ($isDealerCard): ?>
      <span class="pcard__tier"><?= e(price_type_name($cardPriceType)) ?>-цена</span>
    <?php endif; ?>
  </a>
  <div class="pcard__body">
    <div class="pcard__meta">
      <span><?= e($p['category_name']) ?></span>
      <span class="mono"><?= e($p['article']) ?></span>
    </div>
    <h3 class="pcard__title"><a href="/product/<?= e($p['code']) ?>"><?= e($p['name']) ?></a></h3>
    <p class="pcard__desc"><?= e($p['short_desc']) ?></p>

    <div class="stock-line <?= e($cardStock['class']) ?>">
      <span class="stock-line__dot" aria-hidden="true"></span>
      <strong><?= e($cardStock['label']) ?></strong>
      <span class="stock-line__hint"><?= e($cardStock['hint']) ?></span>
    </div>

    <div class="pcard__foot">
      <div class="pcard__price">
        <?php if ($isDealerCard): ?>
          <small>ваша цена · <?= e(price_type_name($cardPriceType)) ?></small>
          <strong><?= format_money($cardMyPrice) ?></strong>
          <span>за 1 <?= e($p['unit']) ?></span>
        <?php else: ?>
          <small>оптовая цена</small>
          <strong>от <?= format_money($cardOptPrice) ?></strong>
          <span>за 1 <?= e($p['unit']) ?></span>
        <?php endif; ?>
      </div>

      <?php if ($isDealerCard): ?>
        <form class="pcard__add" method="post" action="/cart/add">
          <?= csrf_field() ?>
          <input type="hidden" name="product_code" value="<?= e($p['code']) ?>">
          <input type="hidden" name="return_to" value="<?= e($cardReturnTo) ?>">
          <label class="sr-only" for="qty-<?= e($p['code']) ?>">Количество, <?= e($p['unit']) ?></label>
          <input class="input input--qty" id="qty-<?= e($p['code']) ?>" type="number" name="qty" value="1" min="1" max="9999" inputmode="numeric">
          <button class="btn btn--primary btn--icon" type="submit" aria-label="Добавить в корзину"><?= icon('cart') ?></button>
        </form>
      <?php else: ?>
        <a class="btn btn--dark btn--sm" href="/login" data-auth-prompt-open>Войти для заказа</a>
      <?php endif; ?>
    </div>
  </div>
</article>
