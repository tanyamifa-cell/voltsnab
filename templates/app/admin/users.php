<?php
/** @var array $user */
/** @var array $users */
/** @var array $clients */
$clientNames = [];
foreach ($clients as $cp) {
    $clientNames[$cp['code']] = $cp['name'] . ' · ' . price_type_name((string) $cp['price_type']);
}
$roleClasses = ['admin' => 'badge--violet', 'manager' => 'badge--blue', 'dealer' => 'badge--yellow'];
?>
<div class="page-title">
  <div>
    <h1>Пользователи</h1>
    <p><?= count($users) ?> <?= plural(count($users), ['учётная запись', 'учётные записи', 'учётных записей']) ?> · дилеры привязываются к контрагентам из 1С</p>
  </div>
</div>

<div class="users-layout">
  <section class="card form-card form-card--flat">
    <div class="card__head">
      <h2 class="card__title">Создать пользователя</h2>
    </div>
    <form class="form" method="post" action="/admin/users/create" data-user-form>
      <?= csrf_field() ?>
      <div class="field">
        <label for="u-name">ФИО *</label>
        <input class="input" id="u-name" name="full_name" placeholder="Например, Пётр Смирнов" autocomplete="off" required>
      </div>
      <div class="field">
        <label for="u-email">Email *</label>
        <input class="input" id="u-email" type="email" name="email" placeholder="user@company.ru" autocomplete="off" required>
      </div>
      <div class="field">
        <label for="u-role">Роль *</label>
        <select class="select" id="u-role" name="role" data-role-select>
          <option value="dealer" selected>Дилер — свой кабинет с ценами и заказами</option>
          <option value="manager">Менеджер — заказы, клиенты, заявки</option>
          <option value="admin">Администратор — полный доступ и обмен с 1С</option>
        </select>
      </div>
      <div class="field" data-role-field="dealer">
        <label for="u-cp">Контрагент из 1С *</label>
        <select class="select" id="u-cp" name="counterparty_code">
          <option value="">— выберите контрагента —</option>
          <?php foreach ($clients as $cp): ?>
            <option value="<?= e($cp['code']) ?>"><?= e($cp['name']) ?> · <?= e(price_type_name((string) $cp['price_type'])) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="field__hint">От контрагента зависят тип цен, лимит и какие заказы увидит дилер.</span>
      </div>
      <button class="btn btn--primary btn--block" type="submit">Создать и выдать временный пароль</button>
      <p class="form__hint">Пользователь получит временный пароль (он появится в сообщении сверху). При первом входе система попросит придумать новый.</p>
    </form>
  </section>

  <section class="card">
    <div class="card__head">
      <h2 class="card__title">Все пользователи</h2>
      <span class="card__sub">учётные записи сайта</span>
    </div>
    <div class="table-wrap">
      <table class="table user-table">
        <thead>
          <tr><th>Пользователь</th><th>Роль</th><th>Контрагент из 1С</th><th>Создан</th><th>Статус</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): $isSelf = (int) $u['id'] === (int) $user['id']; ?>
            <tr class="<?= (int) $u['is_blocked'] === 1 ? 'is-blocked' : '' ?>">
              <td>
                <div class="table-user">
                  <span class="avatar avatar--sm <?= e(avatar_class((int) $u['id'])) ?>"><?= e(initials((string) $u['full_name'])) ?></span>
                  <div>
                    <strong><?= e($u['full_name']) ?> <?php if ($isSelf): ?><span class="badge badge--gray badge--xs">это вы</span><?php endif; ?></strong>
                    <small class="cell-sub"><?= e($u['email']) ?></small>
                  </div>
                </div>
              </td>
              <td><span class="badge <?= e($roleClasses[$u['role']] ?? 'badge--gray') ?>"><?= e(role_label((string) $u['role'])) ?></span></td>
              <td>
                <?php if ($u['role'] === 'dealer'): ?>
                  <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/link" class="inline-form" data-autosubmit>
                    <?= csrf_field() ?>
                    <label class="sr-only" for="cp-link-<?= (int) $u['id'] ?>">Контрагент пользователя <?= e($u['full_name']) ?></label>
                    <select class="select select--sm" id="cp-link-<?= (int) $u['id'] ?>" name="counterparty_code">
                      <option value="">— не привязан —</option>
                      <?php foreach ($clients as $cp): ?>
                        <option value="<?= e($cp['code']) ?>" <?= (string) $u['counterparty_code'] === (string) $cp['code'] ? 'selected' : '' ?>><?= e($cp['name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn--ghost btn--sm" type="submit">OK</button></noscript>
                  </form>
                <?php else: ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
              <td><?= e(format_date_ru($u['created_at'])) ?></td>
              <td>
                <?php if ((int) $u['is_blocked'] === 1): ?>
                  <span class="badge badge--red">Заблокирован</span>
                <?php else: ?>
                  <span class="badge badge--green">Активен</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="row-actions">
                  <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/reset" data-confirm="Сбросить пароль пользователю <?= e($u['email']) ?>? Он получит новый временный пароль.">
                    <?= csrf_field() ?>
                    <button class="btn btn--ghost btn--xs" type="submit" title="Сбросить пароль"><?= icon('lock') ?> Сброс</button>
                  </form>
                  <?php if (!$isSelf): ?>
                    <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/toggle" data-confirm="<?= (int) $u['is_blocked'] === 1 ? 'Разблокировать пользователя?' : 'Заблокировать пользователя? Он потеряет доступ в кабинет.' ?>">
                      <?= csrf_field() ?>
                      <button class="btn btn--ghost btn--xs<?= (int) $u['is_blocked'] === 1 ? '' : ' btn--danger-text' ?>" type="submit"><?= (int) $u['is_blocked'] === 1 ? 'Разблокировать' : 'Заблокировать' ?></button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
