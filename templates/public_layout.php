<?php
$pageTitle = $pageTitle ?? 'ВольтСнаб — электротехника оптом со склада в Екатеринбурге';
$metaDescription = $metaDescription ?? 'ВольтСнаб — оптовые поставки электротехники с 2011 года: кабель, автоматика, освещение, розетки и электромонтажные изделия. Склады в Екатеринбурге, персональные цены для дилеров, документы для бухгалтерии.';
$current = current_user();
$cabinetHref = $current ? role_home((string) $current['role']) : '/login';
$bodyClass = $bodyClass ?? 'public-body';
$syncLayoutInfo = sync_info();
$cartTotal = ($current && $current['role'] === 'dealer') ? cart_count($current) : 0;
$currentPublicPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isIntegrationPage = $currentPublicPath === '/integration';
$isLoginPage = $currentPublicPath === '/login';
// На странице входа сообщения показываются внутри правой белой панели, а не над тёмным блоком.
$flashSuccess = $isLoginPage ? null : flash_get('success');
$flashError = $isLoginPage ? null : flash_get('error');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDescription) ?>">
  <meta name="theme-color" content="#10161C">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="ru_RU">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDescription) ?>">
  <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Onest:wght@400;500;600;700&family=Unbounded:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
  <script>
    (function () {
      var doc = document.documentElement;
      if ("IntersectionObserver" in window && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        doc.classList.add("js");
      }
    })();
  </script>
</head>
<body class="<?= e($bodyClass) ?>" data-sync-watch data-sync-revision="<?= (int) $syncLayoutInfo['revision'] ?>" data-sync-auto="1">
  <a class="skip-link" href="#main">Перейти к содержимому</a>

  <div class="topline">
    <div class="container topline__inner">
      <span class="topline__geo">Екатеринбург · оптовые поставки электротехники с 2011 года</span>
      <span class="topline__contacts">
        <span class="topline__hours">Пн–Пт 9:00–18:00</span>
        <a href="tel:+73432104418">+7 (343) 210-44-18</a>
      </span>
    </div>
  </div>

  <header class="pub-header" data-pub-header>
    <div class="container pub-header__inner">
      <?php $brandHref = '/'; require TEMPLATES_DIR . '/partials/brand.php'; ?>

      <nav class="pub-nav" id="pub-nav" aria-label="Основная навигация">
        <a href="/catalog">Каталог</a>
        <a href="/#about">О компании</a>
        <a href="/become-partner">Партнёрам</a>
        <a class="pub-nav__sync<?= $isIntegrationPage ? ' is-current' : '' ?>" href="/integration"<?= $isIntegrationPage ? ' aria-current="page"' : '' ?>>
          <span class="pub-nav__arrow" aria-hidden="true">
            <svg viewBox="0 0 40 34" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M5 5c11 1 19 8 23 20"/>
              <path d="M21 19l7 6 5-10"/>
            </svg>
          </span>
          <span class="pub-nav__label">Обмен с 1С</span>
          <span class="pub-nav__spark" aria-hidden="true"></span>
        </a>
        <a href="/login" class="pub-nav__mobile-only">Вход в кабинет</a>
      </nav>

      <div class="pub-header__actions">
        <?php if ($current && $current['role'] === 'dealer'): ?>
          <a class="header-cart" href="/dealer/cart" aria-label="Корзина: <?= $cartTotal ?> позиций">
            <?= icon('cart') ?>
            <span class="header-cart__label">Корзина</span>
            <?php if ($cartTotal > 0): ?><span class="header-cart__count"><?= $cartTotal ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
        <a class="btn btn--primary btn--sm" href="<?= e($cabinetHref) ?>"><?= $current ? 'Кабинет' : 'Войти' ?> <span class="btn__icon"><?= icon('arrow') ?></span></a>
        <button class="menu-toggle" type="button" data-menu-toggle aria-label="Открыть меню" aria-expanded="false" aria-controls="pub-nav">
          <?= icon('menu') ?>
        </button>
      </div>
    </div>
  </header>

  <?php if ($flashSuccess || $flashError): ?>
    <div class="container flash-zone">
      <?php if ($flashSuccess): ?>
        <div class="alert alert--success" role="status"><?= icon('check') ?><span><?= e((string) $flashSuccess) ?></span></div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="alert alert--error" role="alert"><?= icon('alert') ?><span><?= e((string) $flashError) ?></span></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <main id="main">
    <?= $content ?>
  </main>

  <footer class="pub-footer">
    <div class="container">
      <div class="pub-footer__grid">
        <div class="pub-footer__brand">
          <?php $brandHref = '/'; require TEMPLATES_DIR . '/partials/brand.php'; ?>
          <p>Оптовый поставщик кабеля, автоматики, освещения и электромонтажных изделий. С 2011 года обеспечиваем электрикой объекты в Екатеринбурге и Свердловской области.</p>
          <div class="pub-footer__contacts">
            <a href="tel:+73432104418"><?= icon('phone') ?> +7 (343) 210-44-18</a>
            <a href="mailto:opt@volt-snab.ru"><?= icon('mail') ?> opt@volt-snab.ru</a>
            <span class="pub-footer__address"><?= icon('warehouse') ?> 620014, Екатеринбург, ул. Электриков, 14, оф. 305</span>
          </div>
        </div>
        <div class="pub-footer__col">
          <h3>Каталог</h3>
          <?php foreach (categories_list() as $cat): ?>
            <a href="/catalog?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="pub-footer__col">
          <h3>Покупателям</h3>
          <a href="/catalog">Весь каталог</a>
          <a href="/become-partner">Стать партнёром</a>
          <a href="/login">Вход в личный кабинет</a>
          <a href="/#how">Как мы работаем</a>
        </div>
        <div class="pub-footer__col">
          <h3>Компания</h3>
          <a href="/#about">О компании</a>
          <a href="/#how">Как мы работаем</a>
          <a href="/#partners">Дилеры и подрядчики</a>
          <a href="/integration">Обмен с 1С</a>
        </div>
      </div>
      <div class="pub-footer__bottom">
        <span>© 2026 «ВольтСнаб». Оптовые поставки электротехники.</span>
        <span>Демо-проект для портфолио · компании, товары и цены вымышлены</span>
      </div>
    </div>
  </footer>

  <div class="cart-pop" data-cart-pop hidden role="status" aria-live="polite" aria-label="Корзина">
    <div class="cart-pop__head">
      <span class="cart-pop__title"><span class="cart-pop__icon"><?= icon('cart') ?></span><span data-cart-pop-title>Товар добавлен в корзину</span></span>
      <button class="cart-pop__close" type="button" data-cart-pop-close aria-label="Закрыть окно корзины" title="Закрыть"><?= icon('close') ?></button>
    </div>
    <div class="cart-pop__body" data-cart-pop-body>
      <div class="cart-pop__list" data-cart-pop-list></div>
      <div class="cart-pop__foot">
        <span class="cart-pop__total" data-cart-pop-total></span>
        <a class="btn btn--primary btn--sm" href="/dealer/cart" data-cart-pop-link>Перейти в корзину <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>

  <div class="auth-prompt" data-auth-prompt hidden>
    <div class="auth-prompt__backdrop" data-auth-prompt-close></div>
    <div class="auth-prompt__card" role="dialog" aria-modal="true" aria-labelledby="auth-prompt-title">
      <button class="auth-prompt__close" type="button" data-auth-prompt-close aria-label="Закрыть"><?= icon('close') ?></button>
      <span class="auth-prompt__icon" aria-hidden="true"><?= icon('lock') ?></span>
      <h2 id="auth-prompt-title">Покупки доступны после входа</h2>
      <p>Чтобы добавить товар в корзину и оформить заказ, войдите в личный кабинет. Персональные цены, остатки по складам и документы откроются сразу после входа.</p>
      <ul class="auth-prompt__list">
        <li><?= icon('check') ?> Персональные цены для вашей компании</li>
        <li><?= icon('check') ?> Остатки по складам и заказ в пару кликов</li>
        <li><?= icon('check') ?> Счета, УПД и накладные в кабинете</li>
      </ul>
      <div class="auth-prompt__actions">
        <a class="btn btn--primary btn--lg" href="/login">Войти в кабинет <span class="btn__icon"><?= icon('arrow') ?></span></a>
        <a class="btn btn--ghost btn--lg" href="/become-partner">Получить доступ</a>
      </div>
      <p class="auth-prompt__note">Демо-доступы показаны на странице входа и подставляются одним кликом.</p>
    </div>
  </div>

  <button class="to-top" type="button" data-to-top aria-label="Вернуться наверх" title="Наверх">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
      <path d="M12 19V5"/>
      <path d="M6 11l6-6 6 6"/>
    </svg>
  </button>

  <div class="sync-toast" data-sync-toast hidden>
    <span class="sync-toast__dot"></span>
    <span data-sync-toast-text>Цены и наличие обновились</span>
    <button class="btn btn--primary btn--sm" type="button" data-sync-reload>Показать</button>
  </div>

  <script src="/assets/js/app.js" defer></script>
</body>
</html>
