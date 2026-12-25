<?php
/** @var string $brandHref */
$brandHref = $brandHref ?? '/';
?>
<a class="brand" href="<?= e($brandHref) ?>" aria-label="ВольтСнаб — на главную">
  <span class="brand__mark" aria-hidden="true">
    <svg viewBox="0 0 32 32" fill="none"><path d="M18.2 3.5 7.5 18.2h7.3L13 28.5l11.5-15.3h-7.6l1.3-9.7Z" fill="currentColor"/></svg>
  </span>
  <span class="brand__text">
    <strong>Вольт<span>Снаб</span></strong>
    <small>электротехника оптом</small>
  </span>
</a>
