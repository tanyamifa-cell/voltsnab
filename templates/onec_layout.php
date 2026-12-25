<?php
/** @var string $viewContent */
/** @var string $pageTitle */
/** @var string $activeNav */
$activeNav = $activeNav ?? '';
$nav = nav_for_onec();
$successMessage = flash_get('success');
$errorMessage = flash_get('error');
$onecHeaderRevision = onec_revision();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/css/onec.css">
</head>
<body class="onec-body">
  <header class="onec-top">
    <div class="onec-top__inner">
      <a class="onec-brand" href="/1c/">
        <span class="onec-brand__badge">1С</span>
        <span class="onec-brand__text">
          <strong>Управление торговлей</strong>
          <small>ВольтСнаб · демо-стенд для проверки обмена с сайтом</small>
        </span>
      </a>
      <div class="onec-top__right">
        <span class="onec-chip" title="Номер последнего изменения в журнале 1С">Версия данных: <b><?= $onecHeaderRevision ?></b></span>
        <a class="onec-top__link" href="/" target="_blank" rel="noopener">Открыть сайт</a>
        <?php if (onec_mode() === 'http'): ?>
          <span class="onec-chip onec-chip--warn" title="Сайт сейчас читает данные из настоящей 1С по HTTP">Сайт читает: реальная 1С</span>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <nav class="onec-tabs" aria-label="Разделы 1С">
    <div class="onec-tabs__inner">
      <?php foreach ($nav as $item): ?>
        <a class="onec-tab<?= $activeNav === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $activeNav === $item['key'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>

  <main class="onec-main">
    <div class="onec-banner">
      <?= icon('sync', 'icon onec-banner__icon') ?>
      <span><strong>Это демо-стенд 1С.</strong> Меняйте цены, остатки, статусы заказов, условия и задолженность контрагентов — сайт «ВольтСнаб» подхватит изменения автоматически за 2–3 секунды. Ничего дополнительно нажимать на сайте не нужно.</span>
    </div>

    <?php if ($successMessage): ?>
      <div class="onec-alert onec-alert--success"><?= e((string) $successMessage) ?></div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
      <div class="onec-alert onec-alert--error"><?= e((string) $errorMessage) ?></div>
    <?php endif; ?>

    <?= $viewContent ?>
  </main>

  <footer class="onec-footer">
    <span>1С:Предприятие 8 · Управление торговлей (демо-стенд «ВольтСнаб»)</span>
    <span>Реальные данные не используются. Для боевого режима подключите конфигурацию из каталога <code>1c/src</code>.</span>
  </footer>
</body>
</html>
