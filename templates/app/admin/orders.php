<?php
/** @var array $user */
/** @var array $orders */
/** @var array $filters */
/** @var array $clients */
$hasFilter = $filters['status'] !== '' || $filters['q'] !== '' || $filters['client'] !== '';
?>
<div class="page-title">
  <div>
    <h1>Заказы</h1>
    <p>Найдено <?= count($orders) ?> <?= plural(count($orders), ['заказ', 'заказа', 'заказов']) ?> · статусы и оплата синхронизируются из 1С</p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/1c/orders" target="_blank" rel="noopener"><?= icon('external') ?> Заказы в 1С</a>
  </div>
</div>

<div class="card">
  <form class="filter-bar" method="get" action="/admin/orders">
    <div class="filter-bar__field">
      <label class="sr-only" for="ao-q">Поиск</label>
      <input class="input input--sm" id="ao-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Номер заказа, клиент, комментарий">
    </div>
    <div class="filter-bar__field">
      <label class="sr-only" for="ao-status">Статус</label>
      <select class="select select--sm" id="ao-status" name="status">
        <option value="">Все статусы</option>
        <?php foreach (order_statuses() as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-bar__field">
      <label class="sr-only" for="ao-client">Клиент</label>
      <select class="select select--sm" id="ao-client" name="client">
        <option value="">Все клиенты</option>
        <?php foreach ($clients as $cp): ?>
          <option value="<?= e($cp['code']) ?>" <?= $filters['client'] === $cp['code'] ? 'selected' : '' ?>><?= e($cp['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn--dark btn--sm" type="submit">Показать</button>
    <?php if ($hasFilter): ?><a class="btn btn--ghost btn--sm" href="/admin/orders">Сбросить</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <?php if (!$orders): ?>
    <div class="empty-inline">
      <p>По выбранным условиям заказов нет.</p>
      <?php if ($hasFilter): ?><a class="btn btn--ghost btn--sm" href="/admin/orders">Сбросить фильтр</a><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Номер</th><th>Клиент</th><th>Дата</th><th>Позиций</th><th class="num">Сумма</th><th>Оплата</th><th>Статус в 1С</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): $sm = order_status_meta((string) $o['status']); $pm = payment_status_meta((string) $o['payment_status']); ?>
            <tr>
              <td>
                <a class="link-strong" href="/admin/orders/<?= (int) $o['id'] ?>"><?= e($o['number']) ?></a>
                <?php if ((int) $o['is_site_order'] === 1): ?><span class="badge badge--blue badge--xs">с сайта</span><?php endif; ?>
              </td>
              <td><a class="table-link" href="/admin/orders?client=<?= e($o['counterparty_code']) ?>"><?= e($o['counterparty_name'] ?? '—') ?></a></td>
              <td><?= e(format_date_ru($o['created_at'])) ?></td>
              <td><?= (int) $o['items_count'] ?></td>
              <td class="num"><strong><?= format_money($o['total']) ?></strong></td>
              <td><span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
              <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td class="num"><a class="table-link" href="/admin/orders/<?= (int) $o['id'] ?>">Открыть</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
