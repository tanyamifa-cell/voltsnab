<?php
/** @var array|null $user */
/** @var array $items */
/** @var array $filters */
/** @var array $filtersData */
/** @var array|null $activeCategory */
/** @var string $priceLabel */
/** @var array $sync */
$isDealer = $user && $user['role'] === 'dealer';
$currentCategorySlug = $activeCategory['slug'] ?? '';

$buildUrl = static function (array $overrides = []) use ($filters): string {
    $merged = array_merge($filters, $overrides);
    $merged = array_filter($merged, static fn ($v) => $v !== '' && $v !== null);
    $qs = http_build_query($merged);
    return '/catalog' . ($qs !== '' ? '?' . $qs : '');
};
$sortOptions = [
    '' => 'По порядку каталога',
    'stock' => 'Сначала в наличии',
    'price_asc' => 'Цена: по возрастанию',
    'price_desc' => 'Цена: по убыванию',
    'name' => 'По названию',
];
$hasFilters = $filters['category'] !== '' || $filters['q'] !== '' || $filters['brand'] !== '' || $filters['stock'] !== '';
?>
<div class="page-head page-head--catalog">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Хлебные крошки">
      <a href="/">Главная</a><span>/</span>
      <?php if ($activeCategory): ?>
        <a href="/catalog">Каталог</a><span>/</span><span aria-current="page"><?= e($activeCategory['name']) ?></span>
      <?php else: ?>
        <span aria-current="page">Каталог</span>
      <?php endif; ?>
    </nav>
    <div class="page-head__row">
      <div>
        <h1><?= $activeCategory ? e($activeCategory['name']) . ' оптом' : 'Каталог электротехники оптом' ?></h1>
        <p>Найдено <strong><?= count($items) ?></strong> <?= plural(count($items), ['позиция', 'позиции', 'позиций']) ?> · оптовые цены с НДС, наличие на двух складах в Екатеринбурге</p>
      </div>
      <div class="page-head__aside">
        <span class="price-mode"><?= icon('tag') ?> <span><?= e($priceLabel) ?></span></span>
        <span class="page-head__sync">цены актуальны на <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></span>
      </div>
    </div>
  </div>
</div>

<div class="container catalog-layout">
  <aside class="filters" aria-label="Фильтры каталога">
    <form class="filters__search" method="get" action="/catalog" role="search">
      <label class="sr-only" for="catalog-q">Поиск по каталогу</label>
      <span class="filters__search-icon"><?= icon('search') ?></span>
      <input id="catalog-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Поиск по каталогу" aria-label="Поиск по каталогу">
      <?php if ($filters['category'] !== ''): ?><input type="hidden" name="category" value="<?= e($filters['category']) ?>"><?php endif; ?>
      <?php if ($filters['brand'] !== ''): ?><input type="hidden" name="brand" value="<?= e($filters['brand']) ?>"><?php endif; ?>
      <?php if ($filters['sort'] !== ''): ?><input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"><?php endif; ?>
      <?php if ($filters['stock'] !== ''): ?><input type="hidden" name="stock" value="1"><?php endif; ?>
      <button class="btn btn--primary btn--sm" type="submit">Найти</button>
    </form>

    <div class="filters__group">
      <h2 class="filters__title">Категории</h2>
      <ul class="filters__cats">
        <li>
          <a class="<?= $currentCategorySlug === '' ? 'is-active' : '' ?>" href="<?= e($buildUrl(['category' => ''])) ?>">
            <span>Все категории</span>
            <em><?= array_sum(array_map(fn ($c) => (int) $c['cnt'], $filtersData['categories'])) ?></em>
          </a>
        </li>
        <?php foreach ($filtersData['categories'] as $cat): ?>
          <li>
            <a class="<?= $currentCategorySlug === $cat['slug'] ? 'is-active' : '' ?>" href="<?= e($buildUrl(['category' => $cat['slug']])) ?>">
              <span><?= e($cat['name']) ?></span>
              <em><?= (int) $cat['cnt'] ?></em>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="filters__group">
      <h2 class="filters__title">Бренд</h2>
      <div class="filters__brands">
        <a class="chip<?= $filters['brand'] === '' ? ' is-active' : '' ?>" href="<?= e($buildUrl(['brand' => ''])) ?>">Любой</a>
        <?php foreach ($filtersData['brands'] as $brand): ?>
          <a class="chip<?= $filters['brand'] === $brand['brand'] ? ' is-active' : '' ?>" href="<?= e($buildUrl(['brand' => $brand['brand']])) ?>"><?= e($brand['brand']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="filters__group">
      <h2 class="filters__title">Наличие</h2>
      <form method="get" action="/catalog" data-autosubmit>
        <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
        <?php if ($filters['category'] !== ''): ?><input type="hidden" name="category" value="<?= e($filters['category']) ?>"><?php endif; ?>
        <?php if ($filters['brand'] !== ''): ?><input type="hidden" name="brand" value="<?= e($filters['brand']) ?>"><?php endif; ?>
        <?php if ($filters['sort'] !== ''): ?><input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"><?php endif; ?>
        <label class="switch">
          <input type="checkbox" name="stock" value="1" <?= $filters['stock'] === '1' ? 'checked' : '' ?>>
          <span class="switch__ui" aria-hidden="true"></span>
          <span>Только в наличии</span>
        </label>
      </form>
    </div>

    <?php if ($hasFilters): ?>
      <a class="filters__reset" href="/catalog"><?= icon('close') ?> Сбросить фильтры</a>
    <?php endif; ?>

    <div class="filters__help">
      <?php if ($isDealer): ?>
        <strong>Ваши цены и остатки актуальны</strong>
        <p>Тип цен: «<?= e(price_type_name(effective_price_type($user))) ?>». Если менеджер изменил цену или остаток — страница обновится сама.</p>
      <?php else: ?>
        <strong>Нужны свои цены?</strong>
        <p>Дилерам доступны персональные цены, остатки по складам и заказ в один клик.</p>
        <a class="btn btn--primary btn--sm btn--block" href="/login">Войти в кабинет</a>
        <a class="filters__help-link" href="/become-partner">или оставить заявку на подключение</a>
      <?php endif; ?>
    </div>
  </aside>

  <section class="catalog-main" aria-label="Товары">
    <div class="catalog-toolbar">
      <div class="catalog-toolbar__info">
        <?php if ($filters['q'] !== ''): ?>
          <span class="catalog-toolbar__chip">Поиск: «<?= e($filters['q']) ?>» <a href="<?= e($buildUrl(['q' => ''])) ?>" aria-label="Убрать поиск"><?= icon('close') ?></a></span>
        <?php endif; ?>
        <?php if ($filters['stock'] === '1'): ?>
          <span class="catalog-toolbar__chip">Только в наличии <a href="<?= e($buildUrl(['stock' => ''])) ?>" aria-label="Убрать фильтр"><?= icon('close') ?></a></span>
        <?php endif; ?>
        <?php if ($filters['brand'] !== ''): ?>
          <span class="catalog-toolbar__chip"><?= e($filters['brand']) ?> <a href="<?= e($buildUrl(['brand' => ''])) ?>" aria-label="Убрать бренд"><?= icon('close') ?></a></span>
        <?php endif; ?>
      </div>
      <form class="catalog-sort" method="get" action="/catalog" data-autosubmit>
        <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
        <?php if ($filters['category'] !== ''): ?><input type="hidden" name="category" value="<?= e($filters['category']) ?>"><?php endif; ?>
        <?php if ($filters['brand'] !== ''): ?><input type="hidden" name="brand" value="<?= e($filters['brand']) ?>"><?php endif; ?>
        <?php if ($filters['stock'] !== ''): ?><input type="hidden" name="stock" value="1"><?php endif; ?>
        <label for="catalog-sort">Сортировка</label>
        <select id="catalog-sort" name="sort" class="select select--sm">
          <?php foreach ($sortOptions as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if (!$isDealer): ?>
      <div class="catalog-note">
        <?= icon('shield') ?>
        <p>Показаны базовые оптовые цены. <a href="/login" data-auth-prompt-open>Войдите в кабинет дилера</a>, чтобы увидеть персональную цену, остатки по складам и оформить заказ.</p>
      </div>
    <?php endif; ?>

    <?php if (!$items): ?>
      <div class="empty-state">
        <span class="empty-state__icon"><?= icon('search') ?></span>
        <h2>Ничего не нашлось</h2>
        <p>Попробуйте изменить запрос или сбросить фильтры. Если нужной позиции нет в каталоге — напишите менеджеру: поможем подобрать аналог или привезём под заказ.</p>
        <a class="btn btn--dark" href="/catalog">Сбросить фильтры</a>
      </div>
    <?php else: ?>
      <div class="product-grid product-grid--catalog">
        <?php foreach ($items as $p): ?>
          <?php require TEMPLATES_DIR . '/partials/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
      <p class="catalog-footnote">Показаны все найденные позиции: <?= count($items) ?>. Цены указаны с учётом НДС. Наличие актуально на <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span>.</p>
    <?php endif; ?>
  </section>
</div>
