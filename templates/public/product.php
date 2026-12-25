<?php
/** @var array|null $user */
/** @var array $product */
/** @var int $myPrice */
/** @var int $optPrice */
/** @var string $priceType */
/** @var string $priceLabel */
/** @var array $warehouses */
/** @var array $related */
/** @var array $sync */
$isDealer = $user && $user['role'] === 'dealer';
$stock = stock_meta((int) $product['total_qty'], (int) $product['lead_days']);
$allTypes = seed_catalog_data()['price_types'];
?>
<div class="page-head page-head--product">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Хлебные крошки">
      <a href="/">Главная</a><span>/</span>
      <a href="/catalog">Каталог</a><span>/</span>
      <a href="/catalog?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a><span>/</span>
      <span aria-current="page"><?= e($product['article']) ?></span>
    </nav>
  </div>
</div>

<div class="container product-layout">
  <div class="product-media">
    <div class="product-media__art product-media__art--<?= e($product['category_slug']) ?>">
      <?= product_art((string) $product['category_slug'], 'product-art product-art--xl') ?>
      <span class="product-media__brand"><?= e($product['brand']) ?></span>
      <span class="product-media__cat"><?= e($product['category_name']) ?></span>
    </div>
    <div class="product-media__live">
      <span class="live-dot"></span>
      <span>Отгрузка со склада в Екатеринбурге · цены актуальны на <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></span>
    </div>
  </div>

  <div class="product-info">
    <div class="product-info__meta">
      <span class="product-info__article">Артикул <strong><?= e($product['article']) ?></strong></span>
      <span class="stock-line <?= e($stock['class']) ?>">
        <span class="stock-line__dot" aria-hidden="true"></span>
        <strong><?= e($stock['label']) ?></strong>
        <span class="stock-line__hint"><?= e($stock['hint']) ?></span>
      </span>
    </div>

    <h1><?= e($product['name']) ?></h1>
    <p class="product-info__lead"><?= e($product['short_desc']) ?></p>

    <div class="buy-box">
      <div class="buy-box__price">
        <?php if ($isDealer): ?>
          <span class="buy-box__label"><?= e($priceLabel) ?></span>
          <strong class="buy-box__value"><?= format_money($myPrice) ?></strong>
          <span class="buy-box__unit">за 1 <?= e($product['unit']) ?>, с НДС</span>
        <?php else: ?>
          <span class="buy-box__label">Базовые оптовые цены</span>
          <strong class="buy-box__value">от <?= format_money($optPrice) ?></strong>
          <span class="buy-box__unit">за 1 <?= e($product['unit']) ?>, с НДС</span>
        <?php endif; ?>
      </div>

      <?php if ($isDealer): ?>
        <form class="buy-box__form" method="post" action="/cart/add">
          <?= csrf_field() ?>
          <input type="hidden" name="product_code" value="<?= e($product['code']) ?>">
          <input type="hidden" name="return_to" value="/product/<?= e($product['code']) ?>">
          <label for="product-qty">Количество, <?= e($product['unit']) ?></label>
          <div class="buy-box__controls">
            <input class="input input--qty input--qty-lg" id="product-qty" type="number" name="qty" value="1" min="1" max="9999" inputmode="numeric">
            <button class="btn btn--primary btn--lg" type="submit"><?= icon('cart') ?> Добавить в корзину</button>
          </div>
          <p class="buy-box__hint">Заказ сразу фиксирует цены и количество. Итоговая сумма и счёт придут в личный кабинет.</p>
        </form>
      <?php else: ?>
        <div class="buy-box__guest">
          <a class="btn btn--primary btn--lg" href="/login" data-auth-prompt-open>Войти и заказать</a>
          <a class="btn btn--ghost btn--lg" href="/become-partner">Получить доступ дилера</a>
          <p class="buy-box__hint">После входа увидите персональную цену, остатки по складам и корзину.</p>
        </div>
      <?php endif; ?>
    </div>

    <ul class="product-perks">
      <li><?= icon('truck') ?><span><strong>Отгрузка со складов</strong>Екатеринбург, 2 склада</span></li>
      <li><?= icon('sync') ?><span><strong>Статусы заказа</strong>Принят → комплектация → отгрузка</span></li>
      <li><?= icon('file') ?><span><strong>Документы онлайн</strong>Счёт, УПД и накладная</span></li>
    </ul>

    <div class="product-stock">
      <h2>Наличие по складам</h2>
      <?php if ($isDealer): ?>
        <div class="stock-table">
          <?php foreach ($warehouses as $whCode => $whName): $qty = (int) ($product['stocks'][$whCode] ?? 0); ?>
            <div class="stock-table__row">
              <span><?= e($whName) ?></span>
              <strong class="<?= $qty > 0 ? 'is-in' : 'is-out' ?>"><?= $qty > 0 ? $qty . ' ' . e($product['unit']) : 'нет' ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="stock-table">
          <div class="stock-table__row">
            <span>Суммарно на складах</span>
            <strong class="<?= (int) $product['total_qty'] > 0 ? 'is-in' : 'is-out' ?>"><?= (int) $product['total_qty'] > 0 ? (int) $product['total_qty'] . ' ' . e($product['unit']) : 'под заказ' ?></strong>
          </div>
        </div>
        <p class="product-stock__note">Детализация по складам и резерв доступны в <a href="/login">личном кабинете дилера</a>.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="container product-details">
  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Описание и характеристики</h2>
    </div>
    <div class="product-details__grid">
      <div class="product-details__text">
        <p><?= e($product['description']) ?></p>
        <p class="product-details__note">Цены и наличие на сайте обновляются автоматически. Если позиция закончилась на складе, срок поставки под заказ — <?= (int) $product['lead_days'] ?> <?= plural((int) $product['lead_days'], ['день', 'дня', 'дней']) ?>.</p>
      </div>
      <dl class="spec-list">
        <div><dt>Артикул</dt><dd class="mono"><?= e($product['article']) ?></dd></div>
        <div><dt>Бренд</dt><dd><?= e($product['brand']) ?></dd></div>
        <div><dt>Категория</dt><dd><?= e($product['category_name']) ?></dd></div>
        <div><dt>Единица измерения</dt><dd><?= e($product['unit']) ?></dd></div>
        <div><dt>Срок поставки под заказ</dt><dd><?= (int) $product['lead_days'] ?> <?= plural((int) $product['lead_days'], ['день', 'дня', 'дней']) ?></dd></div>
      </dl>
    </div>
  </section>

  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Цены по типам</h2>
      <span class="card__sub"><?= $isDealer ? 'Ваш тип цен: ' . e(price_type_name($priceType)) : 'Персональные цены — в кабинете дилера' ?></span>
    </div>
    <div class="price-table">
      <?php foreach ($allTypes as $typeCode => $typeName):
          if (!$isDealer && $typeCode !== 'opt') { continue; }
          $priceValue = (int) ($product['prices'][$typeCode] ?? 0);
          $isMine = $isDealer && $typeCode === $priceType;
      ?>
        <div class="price-table__row<?= $isMine ? ' is-mine' : '' ?>">
          <span class="price-table__name"><?= e($typeName) ?><?php if ($isMine): ?> <em>ваш тип цен</em><?php endif; ?></span>
          <strong><?= format_money($priceValue) ?></strong>
          <span class="price-table__unit">за 1 <?= e($product['unit']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if (!$isDealer): ?>
      <p class="price-table__note"><?= icon('lock') ?> Цены «Дилер» и «Партнёр» видны после входа в личный кабинет — они закрепляются за вашей компанией.</p>
    <?php endif; ?>
  </section>
</div>

<?php if ($related): ?>
  <section class="section section--related">
    <div class="container">
      <div class="section-head">
        <div>
          <h2>Из этой же категории</h2>
          <p>Ещё позиции раздела «<?= e($product['category_name']) ?>» с актуальными ценами и остатками.</p>
        </div>
        <a class="link-more" href="/catalog?category=<?= e($product['category_slug']) ?>">Все позиции категории <span class="btn__icon"><?= icon('arrow') ?></span></a>
      </div>
      <div class="product-grid">
        <?php foreach ($related as $p): ?>
          <?php require TEMPLATES_DIR . '/partials/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
