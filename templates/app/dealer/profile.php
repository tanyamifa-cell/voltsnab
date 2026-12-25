<?php
/** @var array $user */
/** @var array|null $cp */
/** @var array $sync */
?>
<div class="page-title">
  <div>
    <h1>Профиль</h1>
    <p>Учётная запись и данные компании · реквизиты и условия загружаются из 1С</p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--primary" href="/change-password?return_to=/dealer/profile"><?= icon('lock') ?> Сменить пароль</a>
  </div>
</div>

<div class="two-col">
  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Компания из 1С</h2>
      <span class="card__sub">обновлено <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></span>
    </div>
    <?php if (!$cp): ?>
      <div class="empty-inline"><p>К аккаунту пока не привязан контрагент. Обратитесь к менеджеру.</p></div>
    <?php else: ?>
      <dl class="detail-list detail-list--2col">
        <div><dt>Наименование</dt><dd><strong><?= e($cp['name']) ?></strong></dd></div>
        <div><dt>Тип цен</dt><dd><span class="badge badge--yellow"><?= e(price_type_name((string) $cp['price_type'])) ?></span></dd></div>
        <div><dt>ИНН</dt><dd class="mono"><?= e($cp['inn']) ?></dd></div>
        <div><dt>КПП</dt><dd class="mono"><?= e($cp['kpp']) ?></dd></div>
        <div><dt>Контактное лицо</dt><dd><?= e($cp['contact_name']) ?></dd></div>
        <div><dt>Телефон</dt><dd><?= e($cp['phone']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($cp['email']) ?></dd></div>
        <div><dt>Менеджер</dt><dd><?= e($cp['manager']) ?></dd></div>
        <div><dt>Кредитный лимит</dt><dd><strong><?= format_money($cp['credit_limit']) ?></strong></dd></div>
        <div><dt>Задолженность</dt><dd><strong class="<?= (int) $cp['debt'] > 0 ? 'text-danger' : '' ?>"><?= format_money($cp['debt']) ?></strong></dd></div>
      </dl>
      <p class="card__note"><?= icon('shield') ?> Реквизиты, тип цен, лимит и задолженность меняются только в 1С. Чтобы изменить данные компании — напишите менеджеру.</p>
    <?php endif; ?>
  </section>

  <div class="stack">
    <section class="card">
      <div class="card__head"><h2 class="card__title">Учётная запись</h2></div>
      <dl class="detail-list">
        <div><dt>Пользователь</dt><dd><strong><?= e($user['full_name']) ?></strong></dd></div>
        <div><dt>Email для входа</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Роль</dt><dd><span class="badge badge--blue"><?= e(role_label((string) $user['role'])) ?></span></dd></div>
        <div><dt>Привязанный контрагент</dt><dd><?= $cp ? e($cp['name']) : '—' ?> <span class="mono muted"><?= e((string) ($user['counterparty_code'] ?? '')) ?></span></dd></div>
        <div><dt>Дата регистрации</dt><dd><?= e(format_date_ru($user['created_at'])) ?></dd></div>
      </dl>
      <div class="card__actions">
        <a class="btn btn--ghost btn--sm" href="/change-password?return_to=/dealer/profile"><?= icon('lock') ?> Сменить пароль</a>
        <a class="btn btn--ghost btn--sm" href="/dealer/price-list.csv"><?= icon('download') ?> Прайс-лист CSV</a>
      </div>
    </section>

    <section class="card card--tint">
      <div class="card__head"><h2 class="card__title">Что обновляется из 1С</h2></div>
      <div class="chips">
        <span class="chip chip--static">Тип цен</span>
        <span class="chip chip--static">Цены номенклатуры</span>
        <span class="chip chip--static">Остатки по складам</span>
        <span class="chip chip--static">Заказы и статусы</span>
        <span class="chip chip--static">Оплаты</span>
        <span class="chip chip--static">Документы</span>
        <span class="chip chip--static">Задолженность и лимит</span>
      </div>
    </section>
  </div>
</div>
