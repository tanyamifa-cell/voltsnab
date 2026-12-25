<?php
$syncBadgeInfo = sync_info();
$syncBadgeOnline = $syncBadgeInfo['ok'];
$syncBadgeTime = format_time($syncBadgeInfo['last_sync_at']);
?>
<span class="sync-pill<?= $syncBadgeOnline ? '' : ' is-offline' ?>" data-sync-pill title="Данные на сайте синхронизируются с 1С автоматически">
  <span class="sync-pill__dot" aria-hidden="true"></span>
  <span class="sync-pill__text"><?= $syncBadgeOnline ? '1С на связи' : '1С недоступна' ?></span>
  <span class="sync-pill__time">обновлено <span class="js-sync-time"><?= e($syncBadgeTime) ?></span></span>
</span>
