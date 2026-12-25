<?php
/** @var array $old */
/** @var array $errors */
$old = is_array($old) ? $old : [];
$errors = is_array($errors) ? $errors : [];
$val = static fn (string $key): string => (string) ($old[$key] ?? '');
?>
<div class="page-head page-head--partner partner-head">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Хлебные крошки">
      <a href="/">Главная</a><span>/</span><span aria-current="page">Стать партнёром</span>
    </nav>
    <div class="partner-head__row">
      <div>
        <h1>Стать партнёром «ВольтСнаб»</h1>
        <p>Персональные цены, наличие на складах и документы онлайн — для дилеров и подрядчиков.</p>
      </div>
      <span class="partner-head__badge"><?= icon('bolt') ?> Доступ в кабинет за 1 день</span>
    </div>
  </div>
</div>

<div class="container partner-simple">
  <div class="partner-simple__left" data-reveal>
    <p class="kicker">Как проходит подключение</p>
    <h2>Три шага — и вы работаете по своим ценам</h2>
    <p class="partner-simple__lead">Оставьте заявку, менеджер свяжется в течение рабочего дня, проверит реквизиты и откроет доступ в личный кабинет.</p>

    <ol class="psteps">
      <li class="pstep">
        <span class="pstep__dot">1</span>
        <div><strong>Заявка</strong><span>Расскажите, что закупаете и в каких объёмах.</span></div>
      </li>
      <li class="pstep">
        <span class="pstep__dot">2</span>
        <div><strong>Договор и тип цен</strong><span>Проверяем реквизиты и закрепляем условия: «Дилер» или «Партнёр».</span></div>
      </li>
      <li class="pstep">
        <span class="pstep__dot">3</span>
        <div><strong>Личный кабинет</strong><span>Логин, временный пароль, персональные цены и остатки по складам.</span></div>
      </li>
    </ol>

    <ul class="partner-simple__perks">
      <li><?= icon('tag') ?> Персональные цены</li>
      <li><?= icon('warehouse') ?> Остатки по складам</li>
      <li><?= icon('file') ?> Документы онлайн</li>
    </ul>

    <div class="partner-simple__contacts">
      <span>Удобнее по телефону?</span>
      <a href="tel:+73432104418">+7 (343) 210-44-18</a>
      <a href="mailto:opt@volt-snab.ru">opt@volt-snab.ru</a>
    </div>
  </div>

  <div class="form-card partner-form" id="form" data-reveal style="--reveal-delay: 120ms">
    <span class="partner-form__ribbon" aria-hidden="true"></span>
    <div class="partner-form__head">
      <div>
        <h2>Заявка на подключение</h2>
        <p class="form-card__sub">Заполните форму — менеджер свяжется с вами в рабочее время.</p>
      </div>
      <span class="partner-form__icon" aria-hidden="true"><?= icon('mail') ?></span>
    </div>

    <form class="form" method="post" action="/become-partner" novalidate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field field--full">
          <label for="p-company">Компания *</label>
          <input class="input<?= isset($errors['company']) ? ' is-invalid' : '' ?>" id="p-company" name="company" value="<?= e($val('company')) ?>" placeholder="ООО «УралПромСвет»" autocomplete="organization" required>
          <?php if (isset($errors['company'])): ?><span class="field__error"><?= e($errors['company']) ?></span><?php endif; ?>
        </div>
        <div class="field">
          <label for="p-contact">Контактное лицо *</label>
          <input class="input<?= isset($errors['contact_name']) ? ' is-invalid' : '' ?>" id="p-contact" name="contact_name" value="<?= e($val('contact_name')) ?>" placeholder="Имя и фамилия" autocomplete="name" required>
          <?php if (isset($errors['contact_name'])): ?><span class="field__error"><?= e($errors['contact_name']) ?></span><?php endif; ?>
        </div>
        <div class="field">
          <label for="p-phone">Телефон *</label>
          <input class="input<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="p-phone" name="phone" value="<?= e($val('phone')) ?>" placeholder="+7 (___) ___-__-__" autocomplete="tel" inputmode="tel" required>
          <?php if (isset($errors['phone'])): ?><span class="field__error"><?= e($errors['phone']) ?></span><?php endif; ?>
        </div>
        <div class="field field--full">
          <label for="p-email">Email *</label>
          <input class="input<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="p-email" type="email" name="email" value="<?= e($val('email')) ?>" placeholder="zakaz@company.ru" autocomplete="email" required>
          <?php if (isset($errors['email'])): ?><span class="field__error"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="field field--full">
          <label for="p-comment">Что закупаете и в каких объёмах</label>
          <textarea class="textarea<?= isset($errors['comment']) ? ' is-invalid' : '' ?>" id="p-comment" name="comment" rows="3" placeholder="Например: кабель и автоматика для объектов, 300–500 тыс. ₽ в месяц"><?= e($val('comment')) ?></textarea>
          <?php if (isset($errors['comment'])): ?><span class="field__error"><?= e($errors['comment']) ?></span><?php endif; ?>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn--primary btn--lg" type="submit">Отправить заявку <span class="btn__icon"><?= icon('arrow') ?></span></button>
        <span class="partner-form__note"><?= icon('clock') ?> Ответим в течение рабочего дня</span>
      </div>
    </form>
  </div>
</div>
