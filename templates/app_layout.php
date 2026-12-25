<?php
/** @var array $user */
/** @var string $viewContent */
/** @var string $pageTitle */
/** @var string $activeNav */
$role = (string) $user['role'];
$nav = nav_for_role($role);
$activeNav = $activeNav ?? '';
$successMessage = flash_get('success');
$errorMessage = flash_get('error');
$syncLayoutInfo = sync_info();
$isDealer = $role === 'dealer';
$sideCartCount = $isDealer ? cart_count($user) : 0;
$cpName = '';
if ($isDealer && !empty($user['counterparty_code'])) {
    $cpRow = counterparty_by_code((string) $user['counterparty_code']);
    $cpName = $cpRow['name'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#10161C">
  <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Onest:wght@400;500;600;700&family=Unbounded:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-body" data-sync-watch data-sync-revision="<?= (int) $syncLayoutInfo['revision'] ?>" data-sync-auto="1">
  <a class="skip-link" href="#app-main">Перейти к содержимому</a>
  <div class="app-shell">
    <aside class="sidebar" data-sidebar>
      <div class="sidebar__top">
        <?php $brandHref = role_home($role); require TEMPLATES_DIR . '/partials/brand.php'; ?>
        <span class="role-chip role-chip--<?= e($role) ?>"><?= e(role_label($role)) ?></span>
        <?php if ($cpName !== ''): ?>
          <span class="sidebar__company"><?= e($cpName) ?></span>
        <?php endif; ?>
      </div>

      <nav class="side-nav" aria-label="Навигация личного кабинета">
        <?php foreach ($nav as $item): ?>
          <a class="side-nav__link<?= $activeNav === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $activeNav === $item['key'] ? ' aria-current="page"' : '' ?>>
            <?= icon($item['icon']) ?>
            <span><?= e($item['label']) ?></span>
            <?php if ($item['key'] === 'cart' && $sideCartCount > 0): ?><span class="side-nav__count"><?= $sideCartCount ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <?php if (!$isDealer): ?>
        <a class="sidebar__onec" href="/1c/" target="_blank" rel="noopener">
          <span class="sidebar__onec-mark">1С</span>
          <span>
            <strong>Эмулятор 1С:УТ</strong>
            <small>Изменения для проверки обмена</small>
          </span>
          <?= icon('external') ?>
        </a>
      <?php else: ?>
        <div class="sidebar__note">
          <?= icon('database') ?>
          <span>Цены и остатки загружены из 1С. Если в 1С что-то изменили — страница обновится сама.</span>
        </div>
      <?php endif; ?>

      <div class="sidebar__foot">
        <div class="side-user">
          <span class="avatar <?= e(avatar_class((int) $user['id'])) ?>"><?= e(initials((string) $user['full_name'])) ?></span>
          <div class="side-user__info">
            <strong><?= e($user['full_name']) ?></strong>
            <span><?= e($user['email']) ?></span>
          </div>
        </div>
        <div class="side-actions">
          <a class="side-action" href="/change-password"><?= icon('lock') ?> Сменить пароль</a>
          <form method="post" action="/logout">
            <?= csrf_field() ?>
            <button class="side-action side-action--logout" type="submit"><?= icon('logout') ?> Выйти</button>
          </form>
        </div>
      </div>
    </aside>

    <div class="app-main-wrap">
      <header class="topbar">
        <div class="topbar__left">
          <button class="topbar__menu" type="button" data-sidebar-toggle aria-label="Меню кабинета" aria-expanded="false"><?= icon('menu') ?></button>
          <div class="topbar__titles">
            <span class="topbar__eyebrow"><?= $isDealer ? 'Кабинет дилера' : 'Панель управления' ?></span>
            <span class="topbar__date"><?= e(format_date_ru(date('Y-m-d'))) ?> · <?= $isDealer ? e(effective_price_label($user)) : 'ВольтСнаб' ?></span>
          </div>
        </div>
        <div class="topbar__right">
          <?php require TEMPLATES_DIR . '/partials/sync_badge.php'; ?>
          <?php if ($isDealer): ?>
            <a class="topbar__cart" href="/dealer/cart" aria-label="Корзина">
              <?= icon('cart') ?><span>Корзина</span>
              <?php if ($sideCartCount > 0): ?><span class="topbar__cart-count"><?= $sideCartCount ?></span><?php endif; ?>
            </a>
          <?php endif; ?>
          <a class="topbar__home" href="/">На сайт <?= icon('arrow') ?></a>
        </div>
      </header>

      <main class="app-main" id="app-main">
        <?php if ($successMessage): ?>
          <div class="alert alert--success" role="status"><?= icon('check') ?><span><?= e((string) $successMessage) ?></span></div>
        <?php endif; ?>
        <?php if ($errorMessage): ?>
          <div class="alert alert--error" role="alert"><?= icon('alert') ?><span><?= e((string) $errorMessage) ?></span></div>
        <?php endif; ?>

        <?= $viewContent ?>
      </main>

      <footer class="app-footer">
        <span>© 2026 «ВольтСнаб» · демо-версия B2B-портала</span>
        <span>Данные синхронизированы с 1С · компании и цены вымышлены</span>
      </footer>
    </div>
  </div>

  <div class="sync-toast" data-sync-toast hidden>
    <span class="sync-toast__dot"></span>
    <span data-sync-toast-text>Данные из 1С обновились</span>
    <button class="btn btn--primary btn--sm" type="button" data-sync-reload>Обновить</button>
  </div>

  <script src="/assets/js/app.js" defer></script>
</body>
</html>
