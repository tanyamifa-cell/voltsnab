<?php
/** @var array|null $user */
/** @var array $sync */
/** @var array $stats */
/** @var array $feed */
$heroTime = format_time($sync['last_sync_at']);
$feedEmptyText = 'Пока изменений нет. Измените цену, остаток или заказ в 1С — событие появится здесь через пару секунд.';
?>
<section class="integration-hero">
  <div class="hero__grid-bg" aria-hidden="true"></div>
  <div class="container integration-hero__inner">
    <div class="integration-hero__copy">
      <p class="hero__kicker"><span class="hero__kicker-dot"></span> Отдельная вкладка · обмен с 1С:УТ</p>
      <h1>Сайт и 1С — <span class="hl">один источник правды</span></h1>
      <p class="hero__lead">Цены, остатки, заказы, оплаты и документы вносятся в 1С и автоматически появляются на сайте и в кабинете дилера за 2–3 секунды. Заказ, оформленный на сайте, возвращается в 1С документом «Заказ клиента».</p>
      <div class="hero__actions">
        <a class="btn btn--primary btn--lg" href="/1c/" target="_blank" rel="noopener">Открыть эмулятор 1С <?= icon('external') ?></a>
        <a class="btn btn--ghost-light btn--lg" href="/login">Войти в кабинет дилера</a>
      </div>
      <p class="integration-hero__notice">
        <?= icon('shield') ?>
        <span>Здесь собрана вся информация об интеграции. Основной сайт — о компании «ВольтСнаб», каталоге и условиях для клиентов. <a href="/">Вернуться на главную</a></span>
      </p>
    </div>

    <aside class="terminal" aria-label="Монитор обмена с 1С">
      <div class="terminal__bar">
        <div class="terminal__app">
          <span class="terminal__onec">1С</span>
          <div>
            <strong>Управление торговлей</strong>
            <small>обмен с сайтом «ВольтСнаб»</small>
          </div>
        </div>
        <span class="terminal__live"><span class="live-dot"></span> LIVE</span>
      </div>

      <div class="terminal__flow" aria-hidden="true">
        <div class="terminal__node">
          <span class="terminal__node-icon">1С</span>
          <span>1С:УТ</span>
        </div>
        <div class="terminal__wire"><span class="terminal__spark"></span></div>
        <div class="terminal__node terminal__node--site">
          <span class="terminal__node-icon"><?= icon('bolt') ?></span>
          <span>Сайт</span>
        </div>
      </div>

      <dl class="terminal__facts">
        <div><dt>Версия данных</dt><dd>#<span class="js-sync-rev"><?= (int) $sync['revision'] ?></span></dd></div>
        <div><dt>Последняя синхронизация</dt><dd><span class="js-sync-time"><?= e($heroTime) ?></span></dd></div>
        <div><dt>Заказов в работе</dt><dd class="js-sync-active-orders"><?= (int) $stats['active_orders'] ?></dd></div>
      </dl>

      <div class="terminal__feed">
        <div class="terminal__feed-title">
          <span>Последние изменения из 1С</span>
          <span class="terminal__feed-sub">подтягиваются автоматически</span>
        </div>
        <?php if ($feed): ?>
          <ul class="tfeed">
            <?php foreach (array_slice($feed, 0, 3) as $event): $meta = feed_kind_meta($event['kind']); ?>
              <li class="tfeed__item">
                <span class="tfeed__icon <?= e($meta['class']) ?>"><?= icon($meta['icon']) ?></span>
                <div class="tfeed__body">
                  <strong><?= e($event['title']) ?></strong>
                  <span><?= e($event['detail']) ?></span>
                </div>
                <time><?= e(time_ago_ru($event['created_at'])) ?></time>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="terminal__empty">Всё актуально. Измените цену или остаток в 1С — событие появится здесь через пару секунд.</p>
        <?php endif; ?>
      </div>

      <div class="terminal__foot">
        <span><span class="js-sync-pill-inline">1С на связи</span> · данные не старше 3 секунд</span>
        <a href="#how">Как это работает</a>
      </div>
    </aside>
  </div>
</section>

<section class="section section--sync section--sync-page" id="how">
  <div class="container">
    <div class="sync-layout">
      <div class="sync-intro">
        <p class="kicker kicker--light">Синхронизация с 1С</p>
        <h2>Один источник правды — 1С. Сайт показывает то же самое, но удобнее и быстрее</h2>
        <p>Никаких «прайс обновили, смотрите во вложении». Менеджер меняет цену, остаток или статус заказа в 1С — дилер видит это в кабинете через пару секунд.</p>

        <div class="sync-diagram" aria-hidden="true">
          <div class="sync-diagram__box">
            <span class="sync-diagram__badge">1С</span>
            <strong>База 1С:УТ</strong>
            <small>цены · остатки · заказы</small>
          </div>
          <div class="sync-diagram__pipe">
            <span class="sync-diagram__label">HTTP-сервис / синхронизация</span>
            <div class="sync-diagram__line"><span></span></div>
            <span class="sync-diagram__status"><span class="live-dot"></span> версия #<?= (int) $sync['revision'] ?></span>
          </div>
          <div class="sync-diagram__box sync-diagram__box--site">
            <span class="sync-diagram__badge sync-diagram__badge--site"><?= icon('bolt') ?></span>
            <strong>Сайт и кабинет</strong>
            <small>каталог · заказы · документы</small>
          </div>
        </div>

        <div class="sync-chips">
          <span>Номенклатура</span><span>Цены по 3 типам</span><span>Остатки по складам</span><span>Контрагенты и лимиты</span><span>Заказы и статусы</span><span>Оплаты и документы</span>
        </div>
      </div>

      <ol class="sync-steps">
        <li class="sync-step">
          <span class="sync-step__num">01</span>
          <div>
            <h3>Меняете данные в 1С</h3>
            <p>Цену, остаток на складе, статус заказа, тип цен или кредитный лимит контрагента — привычными действиями в 1С:УТ.</p>
          </div>
        </li>
        <li class="sync-step">
          <span class="sync-step__num">02</span>
          <div>
            <h3>Сайт забирает изменения</h3>
            <p>Синхронизация сама опрашивает 1С каждые 2–3 секунды по версии данных и забирает только то, что изменилось.</p>
          </div>
        </li>
        <li class="sync-step">
          <span class="sync-step__num">03</span>
          <div>
            <h3>Кабинет обновляется сам</h3>
            <p>Дилер видит новую цену, остаток и статус без перезагрузки страницы — открытая вкладка обновится автоматически.</p>
          </div>
        </li>
        <li class="sync-step">
          <span class="sync-step__num">04</span>
          <div>
            <h3>Заказ уходит обратно в 1С</h3>
            <p>Оформление на сайте создаёт «Заказ клиента» в 1С: цены пересчитываются по типу цен контрагента, задолженность растёт, документы формируются при отгрузке.</p>
          </div>
        </li>
      </ol>
    </div>
  </div>
</section>

<section class="section section--feed-integration">
  <div class="container">
    <div class="section-head" data-reveal>
      <div>
        <h2>Лента изменений из 1С</h2>
        <p>Каждое изменение, которое сайт получил из 1С, попадает в ленту. Она обновляется автоматически — открытая страница перезагрузится, когда данные изменятся.</p>
      </div>
      <a class="link-more" href="/admin/sync">Мониторинг обмена <span class="btn__icon"><?= icon('arrow') ?></span></a>
    </div>
    <div class="integration-feed-layout">
      <section class="card" data-reveal>
        <div class="card__head">
          <h2 class="card__title">Последние события</h2>
          <span class="card__sub">изменения цен, остатков, заказов, оплат и документов</span>
        </div>
        <?php require TEMPLATES_DIR . '/partials/feed_list.php'; ?>
      </section>
      <aside class="integration-info">
        <div class="card" data-reveal style="--reveal-delay: 80ms">
          <div class="card__head"><h2 class="card__title">Кто что видит</h2></div>
          <ul class="integration-info__list">
            <li><span class="badge badge--yellow">Дилер</span><span>События своей компании и своего типа цен: цены, остатки, статусы и документы.</span></li>
            <li><span class="badge badge--blue">Менеджер</span><span>Все заказы, клиенты, задолженность и новые заявки на подключение.</span></li>
            <li><span class="badge badge--violet">Администратор</span><span>Мониторинг обмена: журнал запусков, версии данных и журнал изменений 1С.</span></li>
          </ul>
        </div>
        <div class="card card--tint" data-reveal style="--reveal-delay: 140ms">
          <div class="card__head"><h2 class="card__title">Демо-доступы</h2></div>
          <p class="muted">Проверить обмен можно прямо сейчас: дилер — <code>dealer@volt.test</code>, администратор — <code>admin@volt.test</code>. Пароли подставляются кликом на <a href="/login">странице входа</a>.</p>
        </div>
      </aside>
    </div>
  </div>
</section>

<section class="section section--connect" id="connect">
  <div class="container">
    <div class="section-head" data-reveal>
      <div>
        <h2>Как подключить вашу 1С</h2>
        <p>В проекте уже есть готовая конфигурация 1С:УТ с HTTP-сервисом <code>volt-exchange</code> и демо-база. Сайт переключается на реальную 1С одним файлом настроек.</p>
      </div>
    </div>
    <div class="card sync-howto" data-reveal>
      <div class="sync-howto__grid">
        <ol class="steps-list steps-list--compact">
          <li><span class="steps-list__num">1</span><div><strong>Загрузите конфигурацию из <code>1c/src</code></strong><p>В файловую базу 1С:УТ или тестовую базу — там справочники, документы, регистры и HTTP-сервис <code>volt-exchange</code>. Готовая база лежит в <code>1c/base</code>.</p></div></li>
          <li><span class="steps-list__num">2</span><div><strong>Опубликуйте HTTP-сервис</strong><p>Методы: <code>GET /hs/volt-exchange/snapshot</code> и <code>POST /hs/volt-exchange/order</code>. Заполнить тестовую 1С демо-данными можно методом <code>POST /hs/volt-exchange/import</code>.</p></div></li>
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
      <p class="card__note"><?= icon('shield') ?> <span>Пока реальная 1С не подключена, сайт работает с встроенным эмулятором 1С:УТ — у него тот же контракт обмена. Изменения в эмуляторе сразу попадают на сайт.</span></p>
    </div>
  </div>
</section>

<section class="cta-band">
  <div class="container cta-band__inner">
    <div>
      <h2>Попробуйте обмен вживую</h2>
      <p>Откройте эмулятор 1С в соседней вкладке, измените цену или статус заказа — и посмотрите, как сайт обновится сам.</p>
    </div>
    <div class="cta-band__actions">
      <a class="btn btn--dark btn--lg" href="/1c/" target="_blank" rel="noopener">Открыть эмулятор 1С <?= icon('external') ?></a>
      <a class="btn btn--outline-dark btn--lg" href="/login">Войти в кабинет</a>
    </div>
  </div>
</section>
