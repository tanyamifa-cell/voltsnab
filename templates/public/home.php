<?php
/** @var array|null $user */
/** @var array $featured */
/** @var array $categories */
/** @var array $stats */
/** @var int $warehousesCount */
$yearsOnMarket = max(1, (int) date('Y') - 2011);
$tickerItems = [];
foreach ($categories as $cat) {
    $tickerItems[] = $cat['name'];
}
$tickerItems[] = 'Отгрузка со склада';
$tickerItems[] = 'Документы для бухгалтерии';
$tickerItems[] = 'Доставка по городу и области';

$heroChips = [
    ['kabel', 'Кабель и провод', 'hero-chip--1'],
    ['avtomatika', 'Автоматика', 'hero-chip--2'],
    ['osveschenie', 'Освещение', 'hero-chip--3'],
    ['rozetki', 'Розетки', 'hero-chip--4'],
];
$advantages = [
    ['warehouse', 'Свой склад', 'Ходовые позиции в наличии на двух складах в Екатеринбурге — отгружаем в день заказа.'],
    ['truck', 'Доставка и самовывоз', 'Забирайте со склада или заказывайте доставку до объекта по городу и области.'],
    ['file', 'Документы для бухгалтерии', 'Счёт, УПД и товарная накладная — сразу в личном кабинете после отгрузки.'],
    ['user', 'Персональный менеджер', 'Поможет подобрать аналоги, рассчитать объём и держать заказ на контроле.'],
];
$processSteps = [
    ['request', 'Заявка или заказ', 'Оставьте заявку на подключение или соберите первый заказ в каталоге.'],
    ['select', 'Подбор и цены', 'Менеджер уточнит объём, предложит аналоги и закрепит персональные цены за вашей компанией.'],
    ['ship', 'Сборка и отгрузка', 'Собираем заказ на складе: самовывоз или доставка до объекта в согласованное время.'],
    ['docs', 'Документы и сопровождение', 'Счёт, УПД и накладная доступны в кабинете; менеджер на связи по следующим заказам.'],
];
$dealerCards = [
    ['tag', 'Персональные цены', 'Тип цен и условия работы закрепляются за вашей компанией — цены видны сразу после входа.'],
    ['warehouse', 'Остатки по складам', 'Понятно, что есть в наличии сейчас, а что привезём под заказ и в какой срок.'],
    ['orders', 'Заказы и документы', 'История заказов, статусы сборки и отгрузки, счета и накладные — в одном кабинете.'],
];
?>
<section class="hero hero--company">
  <div class="hero__grid-bg" aria-hidden="true"></div>
  <div class="container hero__inner">
    <div class="hero__copy">
      <p class="hero__kicker"><span class="hero__kicker-dot"></span> «ВольтСнаб» · оптовые поставки электротехники с 2011 года</p>
      <h1>Электротехника, <span class="hl">которая работает</span> на вашем объекте</h1>
      <p class="hero__lead">Кабель и провод, автоматика и щиты, освещение, розетки и электромонтаж — со склада в Екатеринбурге. Для дилеров, монтажных организаций и подрядчиков: персональные цены, наличие на складах и документы для бухгалтерии.</p>

      <form class="hero-search" method="get" action="/catalog" role="search">
        <label class="sr-only" for="hero-q">Поиск по каталогу</label>
        <span class="hero-search__icon"><?= icon('search') ?></span>
        <input id="hero-q" type="search" name="q" placeholder="Артикул или название: ВВГ-3х2,5, автомат 16А, панель 600×600" autocomplete="off">
        <button class="btn btn--primary" type="submit">Найти</button>
      </form>

      <div class="hero__actions">
        <a class="btn btn--primary btn--lg" href="/catalog">Перейти в каталог <span class="btn__icon"><?= icon('arrow') ?></span></a>
        <a class="btn btn--ghost-light btn--lg" href="/become-partner">Стать партнёром</a>
      </div>

      <dl class="hero__stats">
        <div><dt>лет на рынке</dt><dd><span data-count="<?= $yearsOnMarket ?>"><?= $yearsOnMarket ?></span>+</dd></div>
        <div><dt>позиций в каталоге</dt><dd><span data-count="<?= (int) $stats['products'] ?>"><?= (int) $stats['products'] ?></span></dd></div>
        <div><dt>категорий товара</dt><dd><span data-count="<?= (int) $stats['categories'] ?>"><?= (int) $stats['categories'] ?></span></dd></div>
        <div><dt>склада в Екатеринбурге</dt><dd><span data-count="<?= (int) $warehousesCount ?>"><?= (int) $warehousesCount ?></span></dd></div>
      </dl>
    </div>

    <div class="hero-visual" data-drag-zone aria-label="Категории товаров — карточки можно перетаскивать">
      <div class="hero-visual__halo"></div>
      <div class="hero-visual__orbit"></div>
      <div class="hero-visual__orbit hero-visual__orbit--2"></div>
      <svg class="hero-visual__links" data-hero-links aria-hidden="true" focusable="false">
        <path class="hero-visual__link" d=""/>
        <path class="hero-visual__link" d=""/>
        <path class="hero-visual__link" d=""/>
        <path class="hero-visual__link" d=""/>
      </svg>
      <div class="hero-visual__core">
        <span class="hero-visual__bolt"><?= icon('bolt') ?></span>
        <strong>ВольтСнаб</strong>
        <small>электротехника оптом</small>
      </div>
      <?php foreach ($heroChips as $i => [$slug, $label, $class]): ?>
        <div class="hero-chip <?= e($class) ?>" style="--chip-delay: <?= $i * 0.65 ?>s" title="Перетащите карточку мышкой">
          <span class="hero-chip__art"><?= product_art($slug, 'product-art hero-chip__art-svg') ?></span>
          <span class="hero-chip__label"><?= e($label) ?></span>
        </div>
      <?php endforeach; ?>
      <span class="hero-visual__spark hero-visual__spark--1"></span>
      <span class="hero-visual__spark hero-visual__spark--2"></span>
      <span class="hero-visual__spark hero-visual__spark--3"></span>
      <span class="hero-visual__spark hero-visual__spark--4"></span>
    </div>
  </div>

  <div class="hero-ticker" aria-hidden="true">
    <div class="hero-ticker__track">
      <?php for ($copy = 0; $copy < 2; $copy++): ?>
        <div class="hero-ticker__group">
          <?php foreach ($tickerItems as $item): ?>
            <span class="hero-ticker__item"><span class="hero-ticker__dot"></span><?= e($item) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</section>

<section class="section section--cats">
  <div class="container">
    <div class="section-head" data-reveal>
      <div>
        <h2>Шесть групп — один поставщик</h2>
        <p>От кабеля до наконечников: всё, что нужно для объекта, в одном заказе. Наличие на двух складах в Екатеринбурге и оптовые цены — в каталоге.</p>
      </div>
      <a class="link-more" href="/catalog">Весь каталог <span class="btn__icon"><?= icon('arrow') ?></span></a>
    </div>

    <div class="cat-grid">
      <?php foreach ($categories as $i => $cat): ?>
        <a class="cat-card cat-card--<?= ($i % 3) + 1 ?>" href="/catalog?category=<?= e($cat['slug']) ?>" data-reveal style="--reveal-delay: <?= $i * 70 ?>ms">
          <div class="cat-card__art"><?= product_art((string) $cat['slug']) ?></div>
          <div class="cat-card__body">
            <div>
              <h3><?= e($cat['name']) ?></h3>
              <span><?= (int) $cat['cnt'] ?> <?= plural((int) $cat['cnt'], ['позиция', 'позиции', 'позиций']) ?> в каталоге</span>
            </div>
            <span class="cat-card__arrow"><?= icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--featured">
  <div class="container">
    <div class="section-head" data-reveal>
      <div>
        <h2>Ходовые позиции</h2>
        <p>То, что чаще всего заказывают монтажники и подрядчики. Оптовые цены видны сразу, персональные — после входа в кабинет дилера.</p>
      </div>
      <a class="link-more" href="/catalog">Смотреть все <?= (int) $stats['products'] ?> позиций <span class="btn__icon"><?= icon('arrow') ?></span></a>
    </div>

    <div class="product-grid product-grid--home">
      <?php foreach ($featured as $i => $p): ?>
        <div class="product-grid__cell" data-reveal style="--reveal-delay: <?= min($i, 6) * 55 ?>ms">
          <?php require TEMPLATES_DIR . '/partials/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--about" id="about">
  <div class="container">
    <div class="about-layout">
      <div class="about-copy" data-reveal>
        <p class="kicker">О компании</p>
        <h2>«ВольтСнаб» — электротехника для тех, кто строит и монтирует</h2>
        <p>С 2011 года мы поставляем кабель, автоматику, освещение и электромонтажные изделия дилерам, монтажным организациям и подрядчикам Екатеринбурга и Свердловской области.</p>
        <p>Наши склады держат ходовые позиции в постоянном наличии: объект можно закрыть одним заказом — от кабеля и автоматов до розеток, лотков и наконечников. За каждой компанией закреплён менеджер, который помогает с подбором аналогов и сроками поставки.</p>
        <ul class="about-points">
          <li><?= icon('check') ?><span>Собственные склады и запас ходовых позиций</span></li>
          <li><?= icon('check') ?><span>Работаем с дилерами и подрядчиками по договору</span></li>
          <li><?= icon('check') ?><span>Полный пакет документов для бухгалтерии</span></li>
        </ul>
        <a class="btn btn--dark btn--lg" href="/become-partner">Получить условия для компании <span class="btn__icon"><?= icon('arrow') ?></span></a>
      </div>

      <div class="about-stats">
        <div class="about-stat" data-reveal style="--reveal-delay: 60ms">
          <strong data-count="<?= $yearsOnMarket ?>"><?= $yearsOnMarket ?></strong>
          <span>лет на рынке электротехники</span>
        </div>
        <div class="about-stat about-stat--accent" data-reveal style="--reveal-delay: 120ms">
          <strong data-count="<?= (int) $stats['products'] ?>"><?= (int) $stats['products'] ?></strong>
          <span>позиций в каталоге</span>
        </div>
        <div class="about-stat" data-reveal style="--reveal-delay: 180ms">
          <strong data-count="<?= (int) $stats['categories'] ?>"><?= (int) $stats['categories'] ?></strong>
          <span>категорий товара</span>
        </div>
        <div class="about-stat" data-reveal style="--reveal-delay: 240ms">
          <strong data-count="<?= (int) $warehousesCount ?>"><?= (int) $warehousesCount ?></strong>
          <span>склада в Екатеринбурге</span>
        </div>
      </div>
    </div>

    <div class="adv-grid">
      <?php foreach ($advantages as $i => [$ico, $title, $text]): ?>
        <article class="adv-card" data-reveal style="--reveal-delay: <?= $i * 70 ?>ms">
          <span class="adv-card__icon"><?= icon($ico) ?></span>
          <h3><?= e($title) ?></h3>
          <p><?= e($text) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--process" id="how">
  <div class="container">
    <div class="section-head" data-reveal>
      <div>
        <h2>Как мы работаем</h2>
        <p>От первой заявки до отгрузки — четыре понятных шага. Без лишней переписки и ожидания прайсов.</p>
      </div>
      <a class="link-more" href="/become-partner">Оставить заявку <span class="btn__icon"><?= icon('arrow') ?></span></a>
    </div>
    <ol class="process-steps">
      <?php foreach ($processSteps as $i => [$artKey, $title, $text]): ?>
        <li class="process-step process-step--<?= e($artKey) ?>" data-reveal style="--reveal-delay: <?= $i * 90 ?>ms; --step-delay: <?= $i * 0.35 ?>s">
          <div class="process-step__art" aria-hidden="true"><?= process_step_art($artKey) ?></div>
          <div class="process-step__body">
            <span class="process-step__num">0<?= $i + 1 ?></span>
            <div>
              <h3><?= e($title) ?></h3>
              <p><?= e($text) ?></p>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section section--dealers" id="partners">
  <div class="container">
    <div class="dealers-layout">
      <div class="dealers-copy" data-reveal>
        <p class="kicker">Личный кабинет</p>
        <h2>Условия для дилеров и подрядчиков</h2>
        <p>Подключаем компании к личному кабинету: персональные цены, наличие по складам, заказы и документы — в одном месте. Доступ открывает менеджер после короткой заявки.</p>
        <div class="dealers-actions">
          <a class="btn btn--primary btn--lg" href="/become-partner">Стать партнёром <span class="btn__icon"><?= icon('arrow') ?></span></a>
          <a class="btn btn--ghost btn--lg" href="/login">Войти в кабинет</a>
        </div>
      </div>

      <div class="dealers-cards">
        <?php foreach ($dealerCards as $i => [$ico, $title, $text]): ?>
          <article class="dealer-card" data-reveal style="--reveal-delay: <?= $i * 90 ?>ms">
            <span class="dealer-card__icon"><?= icon($ico) ?></span>
            <div>
              <h3><?= e($title) ?></h3>
              <p><?= e($text) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="cta-band">
  <div class="container cta-band__inner">
    <div>
      <h2>Нужен надёжный поставщик электротехники?</h2>
      <p>Подберём аналоги, закрепим персональные цены и соберём заказ на объект. Позвоните или оставьте заявку — ответим в рабочее время.</p>
    </div>
    <div class="cta-band__actions">
      <a class="btn btn--dark btn--lg" href="/become-partner">Оставить заявку <?= icon('arrow') ?></a>
      <a class="btn btn--outline-dark btn--lg" href="tel:+73432104418"><?= icon('phone') ?> +7 (343) 210-44-18</a>
    </div>
  </div>
</section>
