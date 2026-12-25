<?php
/** @var array $user */
/** @var array $clients */
/** @var array $sync */
$totalDebt = array_sum(array_map(fn ($c) => (int) $c['debt'], $clients));
?>
<div class="page-title">
  <div>
    <h1>Клиенты из 1С</h1>
    <p><?= count($clients) ?> <?= plural(count($clients), ['контрагент', 'контрагента', 'контрагентов']) ?> · общая задолженность <?= format_money($totalDebt) ?> · обновлено <span class="js-sync-time"><?= e(format_time($sync['last_sync_at'])) ?></span></p>
  </div>
  <div class="page-title__actions">
    <a class="btn btn--ghost" href="/1c/counterparties" target="_blank" rel="noopener"><?= icon('external') ?> Контрагенты в 1С</a>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Компания</th><th>Тип цен</th><th class="num">Лимит</th><th class="num">Задолженность</th><th>Заказы</th><th>Менеджер</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($clients as $cp):
            $overLimit = (int) $cp['debt'] > (int) $cp['credit_limit'];
            $pct = (int) $cp['credit_limit'] > 0 ? min(100, (int) round((int) $cp['debt'] / (int) $cp['credit_limit'] * 100)) : 0;
            $onecCpUrl = preg_match('/^cp(\d+)$/', (string) $cp['code'], $mm) ? '/1c/counterparties/' . $mm[1] : null;
        ?>
          <tr>
            <td>
              <strong><?= e($cp['name']) ?></strong>
              <small class="cell-sub">ИНН <?= e($cp['inn']) ?> · <?= e($cp['contact_name']) ?> · <?= e($cp['phone']) ?></small>
              <?php if ((int) $cp['users_count'] > 0): ?><span class="badge badge--blue badge--xs">кабинет открыт</span><?php endif; ?>
            </td>
            <td><span class="badge badge--yellow"><?= e(price_type_name((string) $cp['price_type'])) ?></span></td>
            <td class="num"><?= format_money($cp['credit_limit']) ?></td>
            <td class="num">
              <strong class="<?= $overLimit ? 'text-danger' : '' ?>"><?= format_money($cp['debt']) ?></strong>
              <div class="mini-bar<?= $overLimit ? ' mini-bar--danger' : '' ?>"><span style="width: <?= $pct ?>%"></span></div>
              <?php if ($overLimit): ?><small class="cell-sub text-danger">превышен лимит</small><?php endif; ?>
            </td>
            <td>
              <span><strong><?= (int) $cp['active_orders'] ?></strong> в работе</span>
              <small class="cell-sub">всего <?= (int) $cp['orders_count'] ?> на <?= format_money($cp['orders_total']) ?></small>
            </td>
            <td><?= e($cp['manager']) ?></td>
            <td class="num">
              <div class="row-actions">
                <a class="table-link" href="/admin/orders?client=<?= e($cp['code']) ?>">Заказы</a>
                <?php if ($onecCpUrl): ?><a class="table-link" href="<?= e($onecCpUrl) ?>" target="_blank" rel="noopener" title="Открыть контрагента в 1С">1С</a><?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="page-note"><?= icon('sync') ?> Контрагенты, типы цен, кредитные лимиты и задолженность приходят из 1С. Чтобы изменить условия — откройте контрагента в 1С или эмуляторе: сайт подхватит изменения автоматически.</p>
