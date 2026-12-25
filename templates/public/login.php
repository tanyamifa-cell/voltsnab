<?php
/** @var array $demoAccounts */
$old = flash_get('old', []);
$oldEmail = is_array($old) ? (string) ($old['email'] ?? '') : '';
$flashSuccess = flash_get('success');
$flashError = flash_get('error');
?>
<div class="auth-layout">
  <div class="auth-brand">
    <div class="auth-brand__top">
      <?php $brandHref = '/'; require TEMPLATES_DIR . '/partials/brand.php'; ?>
      <a class="auth-brand__back" href="/"><?= icon('arrow_left') ?> На сайт</a>
    </div>
    <div class="auth-brand__body">
      <p class="kicker kicker--light">Личный кабинет</p>
      <h1>Цены, остатки и заказы — для вашей компании</h1>
      <p>Кабинет дилера, менеджера и администратора: персональные цены, наличие по складам, заказы и документы в одном месте.</p>
      <ul class="auth-brand__list">
        <li><?= icon('tag') ?><span><strong>Персональные цены</strong>Тип цен и условия закрепляются за вашей компанией</span></li>
        <li><?= icon('warehouse') ?><span><strong>Остатки по складам</strong>Видно, где лежит товар прямо сейчас</span></li>
        <li><?= icon('orders') ?><span><strong>Заказы и статусы</strong>Комплектация, отгрузка и история заказов</span></li>
        <li><?= icon('wallet') ?><span><strong>Долг, лимит, документы</strong>Счета, УПД и накладные онлайн</span></li>
      </ul>
    </div>
    <div class="auth-brand__foot">
      <span class="live-dot"></span>
      <span>Оптовый отдел на связи · Пн–Пт 9:00–18:00 · +7 (343) 210-44-18</span>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-panel__inner">
      <?php if ($flashError): ?>
        <div class="alert alert--error" role="alert"><?= icon('alert') ?><span><?= e((string) $flashError) ?></span></div>
      <?php endif; ?>
      <?php if ($flashSuccess): ?>
        <div class="alert alert--success" role="status"><?= icon('check') ?><span><?= e((string) $flashSuccess) ?></span></div>
      <?php endif; ?>

      <div class="auth-card">
      <h2>Вход в кабинет</h2>
      <p class="auth-card__sub">Введите email и пароль, чтобы продолжить работу.</p>

      <form class="form" method="post" action="/login" novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="login-email">Email</label>
          <input class="input" id="login-email" type="email" name="email" value="<?= e($oldEmail) ?>" placeholder="dealer@volt.test" autocomplete="email" required autofocus>
        </div>
        <div class="field">
          <label for="login-password">Пароль</label>
          <input class="input" id="login-password" type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
        </div>
        <button class="btn btn--primary btn--lg btn--block" type="submit">Войти в кабинет <span class="btn__icon"><?= icon('arrow') ?></span></button>
      </form>

      <p class="auth-card__alt">Нет доступа? <a href="/become-partner">Оставьте заявку на подключение</a> — менеджер заведёт вашу компанию и откроет кабинет.</p>

      <div class="demo-box">
        <div class="demo-box__head">
          <strong>Демо-доступ</strong>
          <span>Нажмите на карточку — данные подставятся в форму</span>
        </div>
        <div class="demo-list">
          <?php foreach ($demoAccounts as $account): ?>
            <button class="demo-account demo-account--<?= e($account['role']) ?>" type="button" data-demo-email="<?= e($account['email']) ?>" data-demo-password="<?= e($account['password']) ?>">
              <span class="demo-account__role"><?= e($account['role_label']) ?></span>
              <span class="demo-account__name"><?= e($account['name']) ?></span>
              <span class="demo-account__cred mono"><?= e($account['email']) ?> · <?= e($account['password']) ?></span>
              <span class="demo-account__note"><?= e($account['note']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
      </div>
    </div>
  </div>
</div>
