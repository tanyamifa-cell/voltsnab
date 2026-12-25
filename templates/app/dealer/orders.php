<?php
/** @var array $user */
/** @var array $orders */
/** @var array $filters */
$hasFilter = $filters['status'] !== '' || $filters['q'] !== '';
?>
<div class="page-title">
  <div>
    <h1>Мои заказы</h1>
    <p>Найдено <?= count($orders) ?> <?= plural(count($orders), ['заказ', 'заказа', 'заказов']) ?> · статусы и оплата приходят из 1С автоматически</p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--primary" href="/catalog">Собрать новый заказ <span class="btn__icon"><?= icon('arrow') ?></span></a>
  </div>
</div>

<div class="card">
  <form class="filter-bar" method="get" action="/dealer/orders">
    <div class="filter-bar__field">
      <label class="sr-only" for="orders-q">Поиск по номеру или комментарию</label>
      <input class="input input--sm" id="orders-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Номер заказа или комментарий">
    </div>
    <div class="filter-bar__field">
      <label class="sr-only" for="orders-status">Статус</label>
      <select class="select select--sm" id="orders-status" name="status">
        <option value="">Все статусы</option>
        <?php foreach (order_statuses() as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn--dark btn--sm" type="submit">Показать</button>
    <?php if ($hasFilter): ?><a class="btn btn--ghost btn--sm" href="/dealer/orders">Сбросить</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <?php if (!$orders): ?>
    <div class="empty-inline">
      <p><?= $hasFilter ? 'По выбранным условиям заказов нет. Попробуйте сбросить фильтр.' : 'Заказов пока нет. Соберите первый заказ из каталога — он появится в 1С и в этом списке.' ?></p>
      <?php if ($hasFilter): ?><a class="btn btn--ghost btn--sm" href="/dealer/orders">Сбросить фильтр</a><?php else: ?><a class="btn btn--dark btn--sm" href="/catalog">Перейти в каталог</a><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Номер</th><th>Дата</th><th>Позиций</th><th class="num">Сумма</th><th>Оплата</th><th>Статус в 1С</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): $sm = order_status_meta((string) $o['status']); $pm = payment_status_meta((string) $o['payment_status']); ?>
            <tr>
              <td>
                <a class="link-strong" href="/dealer/orders/<?= (int) $o['id'] ?>"><?= e($o['number']) ?></a>
                <?php if ((int) $o['is_site_order'] === 1): ?><span class="badge badge--blue badge--xs">с сайта</span><?php endif; ?>
              </td>
              <td><?= e(format_date_ru($o['created_at'])) ?></td>
              <td><?= (int) $o['items_count'] ?></td>
              <td class="num"><strong><?= format_money($o['total']) ?></strong></td>
              <td>
                <span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span>
                <?php if ($o['payment_status'] === 'partial'): ?><small class="cell-sub"><?= format_money($o['paid_amount']) ?></small><?php endif; ?>
              </td>
              <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td class="num"><a class="table-link" href="/dealer/orders/<?= (int) $o['id'] ?>">Открыть</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
