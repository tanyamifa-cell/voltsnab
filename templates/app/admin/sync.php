<?php
/** @var array $user */
/** @var array $sync */
/** @var array $logs */
/** @var array $journal */
/** @var array $config */
$stats = $sync['stats'];
$sourceLabels = [
    'init' => 'Первичная загрузка',
    'auto' => 'Открытие страницы',
    'poll' => 'API-опрос',
    'order' => 'Оформление заказа',
    'manual' => 'Вручную',
    'seed' => 'Инициализация',
];
$isHttp = $sync['mode'] === 'http';
?>
<div data-no-auto-reload>
  <div class="page-title">
    <div>
      <h1>Обмен с 1С</h1>
      <p>Мониторинг синхронизации сайта с 1С:УТ · последняя проверка <span class="js-sync-time"><?= e(format_time($sync['last_checked_at'])) ?></span></p>
    </div>
    <div class="page-title__actions">
      <a class="btn btn--ghost" href="/1c/" target="_blank" rel="noopener"><?= icon('external') ?> Эмулятор 1С</a>
      <form method="post" action="/admin/sync/run">
        <?= csrf_field() ?>
        <button class="btn btn--primary" type="submit"><?= icon('sync') ?> Синхронизировать сейчас</button>
      </form>
    </div>
  </div>

  <section class="card sync-hero<?= $sync['ok'] ? '' : ' sync-hero--error' ?>">
    <div class="sync-hero__status">
      <span class="sync-hero__pulse<?= $sync['ok'] ? '' : ' is-offline' ?>" aria-hidden="true"></span>
      <div>
        <h2><?= $sync['ok'] ? 'Обмен работает' : 'Обмен недоступен' ?></h2>
        <p>
          <?php if ($sync['ok']): ?>
            Сайт получает данные из <?= $isHttp ? 'реальной 1С через HTTP-сервис' : 'встроенного эмулятора 1С' ?> и автоматически обновляет открытые страницы каждые 2–3 секунды.
          <?php else: ?>
            Последняя попытка синхронизации завершилась ошибкой: <?= e($sync['last_error'] ?: 'нет связи с источником данных') ?>. Сайт продолжает работать на последних загруженных данных.
          <?php endif; ?>
        </p>
      </div>
      <span class="sync-hero__rev">версия <strong>#<?= (int) $sync['revision'] ?></strong></span>
    </div>
    <dl class="sync-facts">
      <div><dt>Режим обмена</dt><dd><?= $isHttp ? 'HTTP-сервис 1С (реальная 1С)' : 'Встроенный эмулятор 1С' ?></dd></div>
      <div><dt>Адрес источника</dt><dd class="mono"><?= $isHttp ? e((string) $config['url']) : '/1c/api/snapshot' ?></dd></div>
      <div><dt>Последняя синхронизация</dt><dd><?= e(format_date_ru($sync['last_sync_at'], true)) ?></dd></div>
      <div><dt>Последняя проверка</dt><dd><?= e(format_date_ru($sync['last_checked_at'], true)) ?></dd></div>
      <div><dt>Длительность последней</dt><dd><?= (int) $sync['last_sync_ms'] ?> мс</dd></div>
      <div><dt>Источник истины</dt><dd>1С:УТ — сайт только отражает данные</dd></div>
    </dl>
  </section>

  <h2 class="section-label">Что сейчас в зеркале сайта</h2>
  <div class="stat-grid">
    <div class="stat"><span>Позиций каталога</span><strong><?= (int) $stats['products'] ?></strong><small><?= (int) $stats['categories'] ?> категорий · <?= (int) $stats['brands'] ?> брендов</small></div>
    <div class="stat"><span>Контрагентов</span><strong><?= (int) $stats['counterparties'] ?></strong><small>с типами цен и лимитами</small></div>
    <div class="stat"><span>Заказов</span><strong><?= (int) $stats['orders'] ?></strong><small><?= (int) $stats['active_orders'] ?> в работе</small></div>
    <div class="stat"><span>Задолженность дилеров</span><strong><?= format_money($stats['debt_total']) ?></strong><small>суммарно по 1С</small></div>
  </div>

  <div class="two-col two-col--wide-left">
    <section class="card">
      <div class="card__head">
        <h2 class="card__title">Журнал синхронизации</h2>
        <span class="card__sub">последние <?= count($logs) ?> запусков</span>
      </div>
      <?php if (!$logs): ?>
        <p class="muted">Запусков ещё не было.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table table--compact">
            <thead><tr><th>Когда</th><th>Источник</th><th class="num">Версия</th><th class="num">Время</th><th class="num">Изменений</th><th>Что изменилось</th></tr></thead>
            <tbody>
              <?php foreach ($logs as $log): ?>
                <tr>
                  <td class="nowrap"><?= e(format_date_ru($log['run_at'], true)) ?></td>
                  <td><?= e($sourceLabels[$log['source']] ?? $log['source']) ?></td>
                  <td class="num mono">#<?= (int) $log['revision'] ?></td>
                  <td class="num"><?= (int) $log['duration_ms'] ?> мс</td>
                  <td class="num"><?= (int) $log['changes_count'] ?></td>
                  <td class="sync-log-summary"><?= e($log['summary']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card__head">
        <h2 class="card__title">Журнал изменений 1С</h2>
        <span class="card__sub"><?= $isHttp ? 'реальная 1С' : 'эмулятор' ?></span>
      </div>
      <?php if (!$journal): ?>
        <div class="feed-empty">
          <span class="feed-empty__icon"><?= icon('database') ?></span>
          <p><?= $isHttp ? 'В режиме HTTP-сервиса журнал изменений смотрите в самой 1С. Сайт ориентируется на версию данных из снимка.' : 'Журнал изменений пуст.' ?></p>
        </div>
      <?php else: ?>
        <ul class="journal">
          <?php foreach ($journal as $entry): ?>
            <li class="journal__item">
              <span class="journal__rev mono">#<?= (int) $entry['id'] ?></span>
              <div class="journal__body">
                <strong><?= e($entry['title']) ?></strong>
                <?php if ($entry['detail'] !== ''): ?><span><?= e($entry['detail']) ?></span><?php endif; ?>
              </div>
              <time><?= e(time_ago_ru($entry['created_at'])) ?></time>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <section class="card sync-howto">
    <div class="card__head">
      <h2 class="card__title">Как переключиться на настоящую 1С</h2>
      <span class="card__sub">конфигурация уже в проекте</span>
    </div>
    <div class="sync-howto__grid">
      <ol class="steps-list steps-list--compact">
        <li><span class="steps-list__num">1</span><div><strong>Загрузите конфигурацию из <code>1c/src</code></strong><p>В файловую базу 1С:УТ (или тестовую базу) — каталог <code>1c/src</code>, база создаётся в <code>1c/base</code>. В конфигурации есть справочники, документы, регистры и HTTP-сервис <code>volt-exchange</code>.</p></div></li>
        <li><span class="steps-list__num">2</span><div><strong>Опубликуйте HTTP-сервис</strong><p>Методы: <code>GET /hs/volt-exchange/snapshot</code>, <code>POST /hs/volt-exchange/order</code>. Заполнить тестовую 1С теми же данными можно методом <code>POST /hs/volt-exchange/import</code>.</p></div></li>
        <li><span class="steps-list__num">3</span><div><strong>Включите режим http на сайте</strong><p>Создайте <code>storage/onec_config.php</code> и укажите URL опубликованного сервиса. Сайт начнёт читать данные из реальной 1С без изменения кода.</p></div></li>
      </ol>
      <pre class="code-block"><code>&lt;?php
// storage/onec_config.php
return [
    'mode'  =&gt; 'http',
    'url'   =&gt; 'http://localhost:8081/volt/hs/volt-exchange',
    'login' =&gt; 'Администратор',
    'password' =&gt; '',
];</code></pre>
    </div>
  </section>
</div>
