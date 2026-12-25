<?php
declare(strict_types=1);

/**
 * Настройки обмена с 1С. По умолчанию сайт читает встроенный эмулятор 1С
 * (storage/onec.sqlite). Для работы с настоящей 1С создайте storage/onec_config.php:
 *
 *   <?php return ['mode' => 'http', 'url' => 'http://localhost:8081/volt/hs/volt-exchange', 'login' => '', 'password' => ''];
 */
function onec_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $config = [
        'mode' => 'builtin',
        'url' => '',
        'login' => '',
        'password' => '',
    ];

    $file = STORAGE_DIR . '/onec_config.php';
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) {
            $config = array_merge($config, $loaded);
        }
    }

    $envMode = getenv('VOLT_ONEC_MODE');
    if (is_string($envMode) && $envMode !== '') {
        $config['mode'] = $envMode;
    }
    $envUrl = getenv('VOLT_ONEC_URL');
    if (is_string($envUrl) && $envUrl !== '') {
        $config['url'] = rtrim($envUrl, '/');
    }

    $config['mode'] = $config['mode'] === 'http' ? 'http' : 'builtin';
    return $config;
}

function onec_mode(): string
{
    return onec_config()['mode'];
}

function sqlite_pdo(string $path): PDO
{
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 6000');
    $pdo->exec('PRAGMA journal_mode = WAL');

    return $pdo;
}

/**
 * База сайта: пользователи, корзина, заявки и синхронизированные с 1С данные.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0775, true);
    }

    $needsInit = !file_exists(DB_PATH) || filesize(DB_PATH) === 0;
    $pdo = sqlite_pdo(DB_PATH);

    if ($needsInit) {
        site_create_schema($pdo);
        site_seed($pdo);
        sync_run('init', true);
    }

    return $pdo;
}

/**
 * База эмулятора 1С (источник истины в демо-режиме).
 */
function onec_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0775, true);
    }

    $needsInit = !file_exists(ONEC_DB_PATH) || filesize(ONEC_DB_PATH) === 0;
    $pdo = sqlite_pdo(ONEC_DB_PATH);

    if ($needsInit) {
        onec_create_schema($pdo);
        onec_seed($pdo);
    }

    return $pdo;
}

function site_create_schema(PDO $pdo): void
{
    $pdo->exec('PRAGMA foreign_keys = ON');

    $statements = [
        "CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE COLLATE NOCASE,
            full_name TEXT NOT NULL,
            role TEXT NOT NULL CHECK (role IN ('admin', 'manager', 'dealer')),
            password_hash TEXT NOT NULL,
            must_change_password INTEGER NOT NULL DEFAULT 0,
            counterparty_code TEXT,
            is_blocked INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )",
        "CREATE TABLE leads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            company TEXT NOT NULL,
            contact_name TEXT NOT NULL,
            phone TEXT NOT NULL,
            email TEXT NOT NULL,
            comment TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'new',
            created_at TEXT NOT NULL,
            processed_at TEXT
        )",
        "CREATE TABLE categories (
            code TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            slug TEXT NOT NULL,
            sort INTEGER NOT NULL DEFAULT 0
        )",
        "CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            article TEXT NOT NULL,
            name TEXT NOT NULL,
            brand TEXT NOT NULL DEFAULT '',
            category_code TEXT NOT NULL,
            unit TEXT NOT NULL DEFAULT 'шт',
            short_desc TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            lead_days INTEGER NOT NULL DEFAULT 5,
            is_active INTEGER NOT NULL DEFAULT 1,
            updated_at TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE price_types (
            code TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            sort INTEGER NOT NULL DEFAULT 0
        )",
        "CREATE TABLE prices (
            product_code TEXT NOT NULL,
            price_type TEXT NOT NULL,
            price INTEGER NOT NULL,
            updated_at TEXT NOT NULL DEFAULT '',
            PRIMARY KEY (product_code, price_type)
        )",
        "CREATE TABLE warehouses (
            code TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            sort INTEGER NOT NULL DEFAULT 0
        )",
        "CREATE TABLE stocks (
            product_code TEXT NOT NULL,
            warehouse_code TEXT NOT NULL,
            qty INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL DEFAULT '',
            PRIMARY KEY (product_code, warehouse_code)
        )",
        "CREATE TABLE counterparties (
            code TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            inn TEXT NOT NULL DEFAULT '',
            kpp TEXT NOT NULL DEFAULT '',
            contact_name TEXT NOT NULL DEFAULT '',
            phone TEXT NOT NULL DEFAULT '',
            email TEXT NOT NULL DEFAULT '',
            price_type TEXT NOT NULL DEFAULT 'opt',
            credit_limit INTEGER NOT NULL DEFAULT 0,
            debt INTEGER NOT NULL DEFAULT 0,
            manager TEXT NOT NULL DEFAULT '',
            updated_at TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            number TEXT NOT NULL,
            counterparty_code TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'new',
            payment_status TEXT NOT NULL DEFAULT 'unpaid',
            paid_amount INTEGER NOT NULL DEFAULT 0,
            delivery_method TEXT NOT NULL DEFAULT 'pickup',
            warehouse_code TEXT NOT NULL DEFAULT 'main',
            comment TEXT NOT NULL DEFAULT '',
            total INTEGER NOT NULL DEFAULT 0,
            source TEXT NOT NULL DEFAULT 'onec',
            is_site_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL DEFAULT '',
            synced_at TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code TEXT NOT NULL,
            product_code TEXT,
            article TEXT NOT NULL DEFAULT '',
            name TEXT NOT NULL,
            unit TEXT NOT NULL DEFAULT 'шт',
            qty INTEGER NOT NULL DEFAULT 1,
            price INTEGER NOT NULL DEFAULT 0,
            sum INTEGER NOT NULL DEFAULT 0
        )",
        "CREATE INDEX idx_order_items_order ON order_items(order_code)",
        "CREATE TABLE order_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code TEXT NOT NULL,
            status TEXT NOT NULL,
            comment TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL
        )",
        "CREATE INDEX idx_order_history_order ON order_history(order_code)",
        "CREATE TABLE payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            counterparty_code TEXT NOT NULL,
            order_code TEXT,
            date TEXT NOT NULL,
            amount INTEGER NOT NULL DEFAULT 0,
            purpose TEXT NOT NULL DEFAULT '',
            document_no TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE documents (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            counterparty_code TEXT NOT NULL,
            order_code TEXT,
            type TEXT NOT NULL,
            number TEXT NOT NULL,
            date TEXT NOT NULL,
            amount INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE cart_items (
            user_id INTEGER NOT NULL,
            product_code TEXT NOT NULL,
            qty INTEGER NOT NULL DEFAULT 1,
            added_at TEXT NOT NULL,
            PRIMARY KEY (user_id, product_code)
        )",
        "CREATE TABLE feed_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            created_at TEXT NOT NULL,
            revision INTEGER NOT NULL DEFAULT 0,
            kind TEXT NOT NULL,
            entity_code TEXT NOT NULL DEFAULT '',
            price_type TEXT,
            counterparty_code TEXT,
            order_code TEXT,
            title TEXT NOT NULL,
            detail TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE sync_state (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        )",
        "CREATE TABLE sync_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            run_at TEXT NOT NULL,
            revision INTEGER NOT NULL DEFAULT 0,
            duration_ms INTEGER NOT NULL DEFAULT 0,
            source TEXT NOT NULL DEFAULT 'auto',
            summary TEXT NOT NULL DEFAULT '',
            changes_count INTEGER NOT NULL DEFAULT 0
        )",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }
}

function site_seed(PDO $pdo): void
{
    $data = seed_catalog_data();
    $now = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare('INSERT INTO users (email, full_name, role, password_hash, must_change_password, counterparty_code, is_blocked, created_at)
        VALUES (?, ?, ?, ?, 0, ?, 0, ?)');
    foreach ($data['users'] as $user) {
        $stmt->execute([
            $user['email'],
            $user['full_name'],
            $user['role'],
            password_hash($user['password'], PASSWORD_DEFAULT),
            $user['counterparty'] !== null ? 'cp' . $user['counterparty'] : null,
            $now,
        ]);
    }

    $leadStmt = $pdo->prepare('INSERT INTO leads (company, contact_name, phone, email, comment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $leadStmt->execute([
        'ООО «УралПромСвет»',
        'Дмитрий Савельев',
        '+7 (343) 298-14-70',
        'info@uralpromsvet.ru',
        'Интересует оптовый прайс на кабель и освещение, планируем закупки от 300 000 ₽ в месяц.',
        'new',
        date('Y-m-d H:i:s', time() - 3 * 3600),
    ]);
    $leadStmt->execute([
        'ИП Кузнецов А. С.',
        'Алексей Кузнецов',
        '+7 (912) 605-77-12',
        'kuznetsov@electro-ekb.ru',
        'Нужен доступ к личному кабинету для заказа автоматики.',
        'processed',
        date('Y-m-d H:i:s', time() - 26 * 3600),
    ]);

    // Небольшая стартовая история изменений из 1С (совпадает с записями журнала 1С).
    $events = [
        ['price', 'p3', 'partner', null, null, 'Цена обновлена: Кабель ВВГнг(А)-LS 5×10', 'Партнёр: 64 500 → 63 200 ₽', 2 * 86400],
        ['stock', 'p24', null, null, null, 'Остаток обновлён: Труба гофрированная ПВХ 20 мм', 'Склад №1 «Центральный»: 30 → 58 бухта', 86400],
        ['order_status', 'o6', null, 'cp1', 'o6', 'Заказ ЗК-001046 — Готов к отгрузке', 'Статус изменён в 1С: Комплектация → Готов', 5 * 3600],
        ['price', 'p14', 'partner', null, null, 'Цена обновлена: Панель светодиодная 600×600, 40Вт, 4000K', 'Партнёр: 1 620 → 1 550 ₽', 3 * 3600],
    ];
    $evtStmt = $pdo->prepare('INSERT INTO feed_events (created_at, revision, kind, entity_code, price_type, counterparty_code, order_code, title, detail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($events as $i => [$kind, $entity, $pt, $cp, $order, $title, $detail, $ago]) {
        $evtStmt->execute([date('Y-m-d H:i:s', time() - $ago), $i + 1, $kind, $entity, $pt, $cp, $order, $title, $detail]);
    }
}

/**
 * Полный сброс обеих демо-баз (используется scripts/seed.php).
 */
function reset_all_databases(): void
{
    foreach ([DB_PATH, ONEC_DB_PATH] as $path) {
        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
