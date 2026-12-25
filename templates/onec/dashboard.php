<?php
/** @var array $stats */
/** @var array $journal */
/** @var array $orders */
/** @var array $sync */
?>
<div class="onec-page-head">
  <div>
    <h1>Главное</h1>
    <p>Демо-база «ВольтСнаб» · данные для сайта и личных кабинетов</p>
  </div>
  <div class="onec-page-head__actions">
    <a class="onec-btn onec-btn--primary" href="/1c/products/new">+ Добавить номенклатуру</a>
    <a class="onec-btn" href="/1c/products">Открыть номенклатуру</a>
  </div>
</div>

<div class="onec-cards">
  <a class="onec-card" href="/1c/products">
    <span>Номенклатура</span>
    <strong><?= (int) $stats['products'] ?></strong>
    <small><?= (int) $stats['products_active'] ?> активных · <?= (int) $stats['prices'] ?> цен · <?= (int) $stats['stock_total'] ?> ед. на складах</small>
  </a>
  <a class="onec-card" href="/1c/counterparties">
    <span>Контрагенты</span>
    <strong><?= (int) $stats['counterparties'] ?></strong>
    <small>общая задолженность <?= format_money($stats['debt_total']) ?></small>
  </a>
  <a class="onec-card" href="/1c/orders">
    <span>Заказы клиентов</span>
    <strong><?= (int) $stats['orders'] ?></strong>
    <small><?= (int) $stats['orders_active'] ?> в работе · <?= (int) $stats['orders_site'] ?> с сайта</small>
  </a>
  <a class="onec-card" href="/1c/journal">
    <span>Журнал изменений</span>
    <strong>#<?= (int) $stats['revision'] ?></strong>
    <small><?= (int) $stats['journal'] ?> записей · версия для обмена с сайтом</small>
  </a>
</div>

<div class="onec-two-col">
  <section class="onec-panel">
    <div class="onec-panel__head">
      <h2>Последние изменения в 1С</h2>
      <a class="onec-link" href="/1c/journal">Весь журнал</a>
    </div>
    <ul class="onec-journal">
      <?php foreach ($journal as $entry): ?>
        <li>
          <span class="onec-journal__rev">#<?= (int) $entry['id'] ?></span>
          <div>
            <strong><?= e($entry['title']) ?></strong>
            <?php if ($entry['detail'] !== ''): ?><small><?= e($entry['detail']) ?></small><?php endif; ?>
          </div>
          <time><?= e(time_ago_ru($entry['created_at'])) ?></time>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="onec-panel">
    <div class="onec-panel__head">
      <h2>Последние заказы</h2>
      <a class="onec-link" href="/1c/orders">Все заказы</a>
    </div>
    <table class="onec-table">
      <thead><tr><th>Номер</th><th>Клиент</th><th>Статус</th><th class="num">Сумма</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): $sm = order_status_meta((string) $o['status']); ?>
          <tr>
            <td><a class="onec-link" href="/1c/orders/<?= (int) $o['id'] ?>"><?= e($o['number']) ?></a><?php if ($o['source'] === 'site'): ?> <span class="onec-tag onec-tag--blue">сайт</span><?php endif; ?></td>
            <td><?= e($o['counterparty_name']) ?></td>
            <td><span class="onec-badge onec-badge--<?= e($o['status']) ?>"><?= e($sm['short']) ?></span></td>
            <td class="num"><?= format_money($o['total']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>

<section class="onec-panel onec-howto">
  <div class="onec-panel__head"><h2>Как проверить обмен с сайтом</h2></div>
  <ol class="onec-howto__steps">
    <li><strong>Откройте сайт в соседней вкладке</strong> — например, <a class="onec-link" href="/catalog" target="_blank">каталог</a> или <a class="onec-link" href="/dealer" target="_blank">кабинет дилера</a> (вход <code>dealer@volt.test</code> / <code>Dealer-Volt-2027</code>).</li>
    <li><strong>Измените данные здесь, в 1С:</strong> цену или остаток в <a class="onec-link" href="/1c/products">номенклатуре</a>, тип цен или задолженность в <a class="onec-link" href="/1c/counterparties">контрагентах</a>, статус или оплату в <a class="onec-link" href="/1c/orders">заказе клиента</a>.</li>
    <li><strong>Вернитесь на вкладку сайта</strong> — открытая страница обновится сама через 2–3 секунды, а в ленте изменений появится событие. Журнал запусков синхронизации — в <a class="onec-link" href="/admin/sync" target="_blank">мониторинге обмена</a> (администратор <code>admin@volt.test</code> / <code>Admin-Volt-2027</code>).</li>
  </ol>
  <p class="onec-note">Сейчас сайт читает: <strong><?= $sync['mode'] === 'http' ? 'реальную 1С по HTTP' : 'этот эмулятор 1С' ?></strong> · версия данных #<?= (int) $sync['revision'] ?> · последняя синхронизация <?= e(format_time($sync['last_sync_at'])) ?>.</p>
</section>
