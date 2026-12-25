<?php
declare(strict_types=1);

/**
 * Полный сброс демо-данных: пересоздаёт базу эмулятора 1С и базу сайта,
 * затем выполняет первичную синхронизацию (1С → сайт).
 *
 * Запуск:  php scripts/seed.php
 */

require __DIR__ . '/../src/bootstrap.php';

reset_all_databases();

$pdo = db(); // создаёт схему, пользователей, заявки и запускает sync_run('init', true)
// Сбрасываем статический PDO, чтобы скрипт не держал файл после завершения.


$stats = site_stats();
$state = sync_info();

echo "Демо-данные пересозданы.\n";
echo "База сайта:      " . DB_PATH . "\n";
echo "База 1С (эмул.): " . ONEC_DB_PATH . "\n";
echo "Версия 1С:       #" . $state['revision'] . "\n";
echo "В каталоге:      {$stats['products']} позиций, {$stats['categories']} категорий, {$stats['counterparties']} контрагентов\n";
echo "Заказов:         {$stats['orders']} (в работе: {$stats['active_orders']})\n";
echo "Пользователи:    admin@volt.test, manager@volt.test, dealer@volt.test, dealer2@volt.test\n";
echo "Готово.\n";
