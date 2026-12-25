<?php
/** @var array $user */
/** @var string $returnTo */
$mustChange = (int) $user['must_change_password'] === 1;
?>
<div class="page-title">
  <div>
    <h1>Смена пароля</h1>
    <p><?= $mustChange ? 'Вы вошли по временному паролю. Придумайте новый пароль, чтобы продолжить работу.' : 'Новый пароль должен содержать не менее 8 символов, буквы и цифры.' ?></p>
  </div>
</div>

<div class="card card--narrow">
  <form class="form" method="post" action="/change-password">
    <?= csrf_field() ?>
    <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
    <div class="field">
      <label for="cp-current">Текущий пароль</label>
      <input class="input" id="cp-current" type="password" name="current_password" autocomplete="current-password" required>
    </div>
    <div class="field">
      <label for="cp-new">Новый пароль</label>
      <input class="input" id="cp-new" type="password" name="new_password" autocomplete="new-password" minlength="8" required>
      <span class="field__hint">Минимум 8 символов, хотя бы одна буква и одна цифра.</span>
    </div>
    <div class="field">
      <label for="cp-confirm">Повторите новый пароль</label>
      <input class="input" id="cp-confirm" type="password" name="new_password_confirm" autocomplete="new-password" minlength="8" required>
    </div>
    <div class="form-actions">
      <button class="btn btn--primary btn--lg" type="submit">Сохранить новый пароль</button>
      <?php if (!$mustChange): ?>
        <a class="btn btn--ghost" href="<?= e($returnTo) ?>">Отмена</a>
      <?php endif; ?>
    </div>
  </form>
  <?php if ($mustChange): ?>
    <form method="post" action="/logout" class="mt-16">
      <?= csrf_field() ?>
      <button class="btn btn--ghost" type="submit"><?= icon('logout') ?> Выйти из кабинета</button>
    </form>
  <?php endif; ?>
</div>
