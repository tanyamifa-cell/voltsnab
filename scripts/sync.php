<?php
declare(strict_types=1);

/**
 * Синхронизация 1С → сайт из командной строки.
 *
 *   php scripts/sync.php             — один запуск (удобно для cron)
 *   php scripts/sync.php --watch     — постоянный опрос каждые 2 секунды
 *   php scripts/sync.php --force     — принудительно перечитать снимок 1С
 */

require __DIR__ . '/../src/bootstrap.php';

$args = $argv ?? [];
$watch = in_array('--watch', $args, true);
$force = in_array('--force', $args, true);

if (!$watch) {
    $result = sync_run('cli', $force);
    if (($result['ok'] ?? false) === false) {
        fwrite(STDERR, 'Ошибка синхронизации: ' . ($result['error'] ?? 'неизвестно') . "\n");
        exit(1);
    }
    echo 'Синхронизация: версия #' . ($result['revision'] ?? 0) . ', ' . ($result['duration_ms'] ?? 0) . ' мс';
    if (!empty($result['changed'])) {
        echo ', изменений: ' . (int) ($result['stats']['changes'] ?? 0);
    } else {
        echo ', новых изменений нет';
    }
    echo "\n";
    exit(0);
}

echo "Слежу за 1С (режим: " . onec_mode() . "). Ctrl+C — остановить.\n";
while (true) {
    $result = sync_run('cli', $force);
    if (($result['ok'] ?? false) === false) {
        echo '[' . date('H:i:s') . '] ошибка: ' . ($result['error'] ?? 'неизвестно') . "\n";
    } elseif (!empty($result['changed'])) {
        echo '[' . date('H:i:s') . '] синхронизировано: версия #' . ($result['revision'] ?? 0)
            . ', изменений ' . (int) ($result['stats']['changes'] ?? 0)
            . ', ' . ($result['duration_ms'] ?? 0) . ' мс' . "\n";
    }
    sleep(2);
}
