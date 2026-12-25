<?php
declare(strict_types=1);

/* ==========================================================================
   Слой 1С: встроенный эмулятор (storage/onec.sqlite) + адаптер к реальной 1С
   через HTTP-сервис /hs/volt-exchange (режим http в storage/onec_config.php).
   ========================================================================== */

function onec_create_schema(PDO $pdo): void
{
    $statements = [
        "CREATE TABLE meta (key TEXT PRIMARY KEY, value TEXT NOT NULL)",
        "CREATE TABLE categories (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            slug TEXT NOT NULL,
            sort INTEGER NOT NULL DEFAULT 0
        )",
        "CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            article TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            brand TEXT NOT NULL DEFAULT '',
            category_id INTEGER NOT NULL,
            unit TEXT NOT NULL DEFAULT 'шт',
            short_desc TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            lead_days INTEGER NOT NULL DEFAULT 5,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )",
        "CREATE TABLE prices (
            product_id INTEGER NOT NULL,
            price_type TEXT NOT NULL,
            price INTEGER NOT NULL,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (product_id, price_type)
        )",
        "CREATE TABLE stocks (
            product_id INTEGER NOT NULL,
            warehouse_code TEXT NOT NULL,
            qty INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (product_id, warehouse_code)
        )",
        "CREATE TABLE counterparties (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )",
        "CREATE TABLE orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            number TEXT NOT NULL UNIQUE,
            counterparty_id INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT 'new',
            payment_status TEXT NOT NULL DEFAULT 'unpaid',
            paid_amount INTEGER NOT NULL DEFAULT 0,
            delivery_method TEXT NOT NULL DEFAULT 'pickup',
            warehouse_code TEXT NOT NULL DEFAULT 'main',
            comment TEXT NOT NULL DEFAULT '',
            total INTEGER NOT NULL DEFAULT 0,
            source TEXT NOT NULL DEFAULT 'onec',
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )",
        "CREATE TABLE order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER,
            article TEXT NOT NULL DEFAULT '',
            name TEXT NOT NULL,
            unit TEXT NOT NULL DEFAULT 'шт',
            qty INTEGER NOT NULL DEFAULT 1,
            price INTEGER NOT NULL DEFAULT 0,
            sum INTEGER NOT NULL DEFAULT 0
        )",
        "CREATE TABLE order_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            status TEXT NOT NULL,
            comment TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL
        )",
        "CREATE TABLE payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            counterparty_id INTEGER NOT NULL,
            order_id INTEGER,
            date TEXT NOT NULL,
            amount INTEGER NOT NULL DEFAULT 0,
            purpose TEXT NOT NULL DEFAULT '',
            document_no TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE documents (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            counterparty_id INTEGER NOT NULL,
            order_id INTEGER,
            type TEXT NOT NULL,
            number TEXT NOT NULL,
            date TEXT NOT NULL,
            amount INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT ''
        )",
        "CREATE TABLE change_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            created_at TEXT NOT NULL,
            entity TEXT NOT NULL,
            entity_code TEXT NOT NULL DEFAULT '',
            action TEXT NOT NULL DEFAULT '',
            title TEXT NOT NULL,
            detail TEXT NOT NULL DEFAULT ''
        )",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    $pdo->exec("INSERT INTO meta (key, value) VALUES
        ('order_seq', '1046'),
        ('invoice_seq', '1046'),
        ('updf_seq', '318'),
        ('waybill_seq', '412'),
        ('payment_seq', '780')");
}

function onec_journal(PDO $pdo, string $entity, string $entityCode, string $action, string $title, string $detail = '', ?string $createdAt = null): int
{
    $stmt = $pdo->prepare('INSERT INTO change_log (created_at, entity, entity_code, action, title, detail) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$createdAt ?? now_str(), $entity, $entityCode, $action, $title, $detail]);
    return (int) $pdo->lastInsertId();
}

function onec_revision(): int
{
    return (int) onec_db()->query('SELECT COALESCE(MAX(id), 0) FROM change_log')->fetchColumn();
}

function onec_next_counter(string $key, int $start): int
{
    $pdo = onec_db();
    $stmt = $pdo->prepare('SELECT value FROM meta WHERE key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    $next = $value === false ? $start : ((int) $value + 1);
    $upsert = $pdo->prepare('INSERT INTO meta (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $upsert->execute([$key, (string) $next]);
    return $next;
}

function onec_seed(PDO $pdo): void
{
    $data = seed_catalog_data();
    $now = time();

    foreach ($data['categories'] as $id => $cat) {
        $stmt = $pdo->prepare('INSERT INTO categories (id, name, slug, sort) VALUES (?, ?, ?, ?)');
        $stmt->execute([$id, $cat['name'], $cat['slug'], $id]);
    }

    $productIds = [];
    $productPrices = [];
    $i = 0;
    foreach ($data['products'] as $p) {
        $i++;
        $created = date('Y-m-d H:i:s', $now - 40 * 86400 + $i * 120);
        $updated = date('Y-m-d H:i:s', $now - 3 * 86400 + $i * 240);
        $stmt = $pdo->prepare('INSERT INTO products (article, name, brand, category_id, unit, short_desc, description, lead_days, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
        $stmt->execute([$p['article'], $p['name'], $p['brand'], $p['category'], $p['unit'], $p['short'], $p['description'], $p['lead_days'], $created, $updated]);
        $pid = (int) $pdo->lastInsertId();
        $productIds[$p['article']] = $pid;
        $productPrices[$p['article']] = $p['prices'];

        foreach ($p['prices'] as $type => $price) {
            $pdo->prepare('INSERT INTO prices (product_id, price_type, price, updated_at) VALUES (?, ?, ?, ?)')->execute([$pid, $type, $price, $updated]);
        }
        foreach ($p['stocks'] as $wh => $qty) {
            $pdo->prepare('INSERT INTO stocks (product_id, warehouse_code, qty, updated_at) VALUES (?, ?, ?, ?)')->execute([$pid, $wh, $qty, $updated]);
        }
    }

    $cpIds = [];
    $cpTypes = [];
    foreach ($data['counterparties'] as $id => $cp) {
        $created = date('Y-m-d H:i:s', $now - 60 * 86400 + $id * 3600);
        $updated = date('Y-m-d H:i:s', $now - 2 * 86400 + $id * 1800);
        $stmt = $pdo->prepare('INSERT INTO counterparties (id, name, inn, kpp, contact_name, phone, email, price_type, credit_limit, debt, manager, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$id, $cp['name'], $cp['inn'], $cp['kpp'], $cp['contact_name'], $cp['phone'], $cp['email'], $cp['price_type'], $cp['credit_limit'], $cp['debt'], $cp['manager'], $created, $updated]);
        $cpIds[$id] = $id;
        $cpTypes[$id] = $cp['price_type'];
    }

    $invoiceSeq = 1040;
    $updfSeq = 310;
    $waybillSeq = 400;
    $paymentSeq = 770;

    foreach ($data['orders'] as $o) {
        $createdTs = (int) round($now - $o['days_ago'] * 86400);
        $createdAt = date('Y-m-d H:i:s', $createdTs);
        $cpId = $o['counterparty'];
        $priceType = $cpTypes[$cpId];

        $items = [];
        $total = 0;
        foreach ($o['items'] as [$article, $qty]) {
            $pid = $productIds[$article] ?? null;
            if (!$pid) {
                throw new RuntimeException('В сиде заказа неизвестный артикул: ' . $article);
            }
            $price = $productPrices[$article][$priceType];
            $sum = $price * $qty;
            $total += $sum;
            $items[] = ['pid' => $pid, 'article' => $article, 'name' => $data['products'][$pid - 1]['name'], 'unit' => $data['products'][$pid - 1]['unit'], 'qty' => $qty, 'price' => $price, 'sum' => $sum];
        }

        $paidAmount = $o['paid_amount'] === null ? $total : (int) $o['paid_amount'];
        $stmt = $pdo->prepare('INSERT INTO orders (number, counterparty_id, status, payment_status, paid_amount, delivery_method, warehouse_code, comment, total, source, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$o['number'], $cpId, $o['status'], $o['payment_status'], $paidAmount, $o['delivery_method'], $o['warehouse'], $o['comment'], $total, $o['source'], $createdAt, $createdAt]);
        $oid = (int) $pdo->lastInsertId();

        foreach ($items as $item) {
            $pdo->prepare('INSERT INTO order_items (order_id, product_id, article, name, unit, qty, price, sum) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$oid, $item['pid'], $item['article'], $item['name'], $item['unit'], $item['qty'], $item['price'], $item['sum']]);
        }

        // История статусов распределяется по времени жизни заказа.
        $timeline = match ($o['status']) {
            'processing' => ['new', 'processing'],
            'ready' => ['new', 'processing', 'ready'],
            'shipped' => ['new', 'processing', 'ready', 'shipped'],
            'canceled' => ['new', 'canceled'],
            default => ['new'],
        };
        $comments = [
            'new' => $o['source'] === 'site' ? 'Заказ создан на сайте' : 'Заказ создан в 1С',
            'processing' => 'Заказ принят в работу',
            'ready' => 'Заказ собран на складе',
            'shipped' => 'Заказ отгружен со склада',
            'canceled' => 'Заказ отменён',
        ];
        $steps = count($timeline);
        $elapsed = max(0, $now - $createdTs);
        foreach ($timeline as $idx => $status) {
            $ts = $steps === 1 ? $createdTs : (int) round($createdTs + $elapsed * ($idx / $steps) * 0.92);
            $pdo->prepare('INSERT INTO order_history (order_id, status, comment, created_at) VALUES (?, ?, ?, ?)')
                ->execute([$oid, $status, $comments[$status], date('Y-m-d H:i:s', $ts)]);
        }

        // Документы и оплаты.
        if ($o['payment_status'] !== 'unpaid') {
            $invoiceSeq++;
            $invoiceNumber = 'СЧ-' . str_pad((string) $invoiceSeq, 6, '0', STR_PAD_LEFT);
            $docStatus = $o['payment_status'] === 'paid' ? 'Оплачен' : 'Выставлен';
            $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$cpId, $oid, 'invoice', $invoiceNumber, date('Y-m-d', $createdTs + 600), $total, $docStatus]);
        } else {
            $invoiceSeq++;
            $invoiceNumber = 'СЧ-' . str_pad((string) $invoiceSeq, 6, '0', STR_PAD_LEFT);
            $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$cpId, $oid, 'invoice', $invoiceNumber, date('Y-m-d', $createdTs + 600), $total, 'Выставлен']);
        }

        if ($o['status'] === 'shipped') {
            $updfSeq++;
            $waybillSeq++;
            $shipTs = $createdTs + (int) round($elapsed * 0.85);
            $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$cpId, $oid, 'updf', 'УПД-' . str_pad((string) $updfSeq, 6, '0', STR_PAD_LEFT), date('Y-m-d', $shipTs), $total, 'Подписан']);
            $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$cpId, $oid, 'waybill', 'НК-' . str_pad((string) $waybillSeq, 6, '0', STR_PAD_LEFT), date('Y-m-d', $shipTs), $total, 'Отгружен']);
        }

        if ($o['payment_status'] === 'paid' || $o['payment_status'] === 'partial') {
            $paymentSeq++;
            $paymentAmount = $o['payment_status'] === 'paid' ? $total : $paidAmount;
            $payTs = min($now - 3600, $createdTs + (int) round($elapsed * 0.5));
            $pdo->prepare('INSERT INTO payments (counterparty_id, order_id, date, amount, purpose, document_no) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$cpId, $oid, date('Y-m-d', $payTs), $paymentAmount, 'Оплата по заказу ' . $o['number'], 'ПП-' . str_pad((string) (700000 + $paymentSeq), 6, '0', STR_PAD_LEFT)]);
        }
    }

    $pdo->prepare('UPDATE meta SET value = ? WHERE key = ?')->execute([(string) $invoiceSeq, 'invoice_seq']);
    $pdo->prepare('UPDATE meta SET value = ? WHERE key = ?')->execute([(string) $updfSeq, 'updf_seq']);
    $pdo->prepare('UPDATE meta SET value = ? WHERE key = ?')->execute([(string) $waybillSeq, 'waybill_seq']);
    $pdo->prepare('UPDATE meta SET value = ? WHERE key = ?')->execute([(string) $paymentSeq, 'payment_seq']);

    // Несколько записей журнала изменений, чтобы история не была пустой.
    onec_journal($pdo, 'price', 'p3', 'price', 'Изменена цена: Кабель ВВГнг(А)-LS 5×10', 'Партнёр: 64 500 → 63 200 ₽', date('Y-m-d H:i:s', $now - 2 * 86400));
    onec_journal($pdo, 'stock', 'p24', 'stock', 'Изменён остаток: Труба гофрированная ПВХ 20 мм', 'Склад №1 «Центральный»: 30 → 58 бухта', date('Y-m-d H:i:s', $now - 86400));
    onec_journal($pdo, 'order', 'o6', 'status', 'Статус заказа ЗК-001046: Комплектация → Готов к отгрузке', 'Статус изменён менеджером в 1С', date('Y-m-d H:i:s', $now - 5 * 3600));
    onec_journal($pdo, 'price', 'p14', 'price', 'Изменена цена: Панель светодиодная 600×600, 40Вт, 4000K', 'Партнёр: 1 620 → 1 550 ₽', date('Y-m-d H:i:s', $now - 3 * 3600));
}

/* ---- Снимок данных для обмена (формат совпадает с HTTP-сервисом 1С) ------- */

function onec_snapshot(): array
{
    if (onec_mode() === 'http') {
        return onec_http_snapshot();
    }
    return onec_snapshot_builtin();
}

function onec_snapshot_builtin(): array
{
    $pdo = onec_db();
    $data = seed_catalog_data();

    $categories = [];
    foreach ($pdo->query('SELECT * FROM categories ORDER BY sort, id') as $row) {
        $categories[] = ['id' => 'c' . $row['id'], 'name' => $row['name'], 'slug' => $row['slug'], 'sort' => (int) $row['sort']];
    }

    $products = [];
    foreach ($pdo->query('SELECT * FROM products ORDER BY id') as $row) {
        $products[] = [
            'id' => 'p' . $row['id'],
            'article' => $row['article'],
            'name' => $row['name'],
            'brand' => $row['brand'],
            'category_id' => 'c' . $row['category_id'],
            'unit' => $row['unit'],
            'short_desc' => $row['short_desc'],
            'description' => $row['description'],
            'lead_days' => (int) $row['lead_days'],
            'is_active' => (int) $row['is_active'],
            'updated_at' => $row['updated_at'],
        ];
    }

    $prices = [];
    foreach ($pdo->query('SELECT * FROM prices ORDER BY product_id, price_type') as $row) {
        $prices[] = ['product_id' => 'p' . $row['product_id'], 'price_type' => $row['price_type'], 'price' => (int) $row['price'], 'updated_at' => $row['updated_at']];
    }

    $stocks = [];
    foreach ($pdo->query('SELECT * FROM stocks ORDER BY product_id, warehouse_code') as $row) {
        $stocks[] = ['product_id' => 'p' . $row['product_id'], 'warehouse_code' => $row['warehouse_code'], 'qty' => (int) $row['qty'], 'updated_at' => $row['updated_at']];
    }

    $counterparties = [];
    foreach ($pdo->query('SELECT * FROM counterparties ORDER BY id') as $row) {
        $counterparties[] = [
            'code' => 'cp' . $row['id'],
            'name' => $row['name'],
            'inn' => $row['inn'],
            'kpp' => $row['kpp'],
            'contact_name' => $row['contact_name'],
            'phone' => $row['phone'],
            'email' => $row['email'],
            'price_type' => $row['price_type'],
            'credit_limit' => (int) $row['credit_limit'],
            'debt' => (int) $row['debt'],
            'manager' => $row['manager'],
            'updated_at' => $row['updated_at'],
        ];
    }

    $orders = [];
    foreach ($pdo->query('SELECT * FROM orders ORDER BY id') as $row) {
        $orders[] = [
            'id' => 'o' . $row['id'],
            'number' => $row['number'],
            'counterparty_code' => 'cp' . $row['counterparty_id'],
            'status' => $row['status'],
            'payment_status' => $row['payment_status'],
            'paid_amount' => (int) $row['paid_amount'],
            'delivery_method' => $row['delivery_method'],
            'warehouse_code' => $row['warehouse_code'],
            'comment' => $row['comment'],
            'total' => (int) $row['total'],
            'source' => $row['source'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }

    $orderItems = [];
    foreach ($pdo->query('SELECT * FROM order_items ORDER BY id') as $row) {
        $orderItems[] = [
            'order_id' => 'o' . $row['order_id'],
            'product_id' => $row['product_id'] !== null ? 'p' . $row['product_id'] : null,
            'article' => $row['article'],
            'name' => $row['name'],
            'unit' => $row['unit'],
            'qty' => (int) $row['qty'],
            'price' => (int) $row['price'],
            'sum' => (int) $row['sum'],
        ];
    }

    $orderHistory = [];
    foreach ($pdo->query('SELECT * FROM order_history ORDER BY id') as $row) {
        $orderHistory[] = ['order_id' => 'o' . $row['order_id'], 'status' => $row['status'], 'comment' => $row['comment'], 'created_at' => $row['created_at']];
    }

    $payments = [];
    foreach ($pdo->query('SELECT * FROM payments ORDER BY id') as $row) {
        $payments[] = [
            'id' => 'pay' . $row['id'],
            'counterparty_code' => 'cp' . $row['counterparty_id'],
            'order_id' => $row['order_id'] !== null ? 'o' . $row['order_id'] : null,
            'date' => $row['date'],
            'amount' => (int) $row['amount'],
            'purpose' => $row['purpose'],
            'document_no' => $row['document_no'],
        ];
    }

    $documents = [];
    foreach ($pdo->query('SELECT * FROM documents ORDER BY id') as $row) {
        $documents[] = [
            'id' => 'd' . $row['id'],
            'counterparty_code' => 'cp' . $row['counterparty_id'],
            'order_id' => $row['order_id'] !== null ? 'o' . $row['order_id'] : null,
            'type' => $row['type'],
            'number' => $row['number'],
            'date' => $row['date'],
            'amount' => (int) $row['amount'],
            'status' => $row['status'],
        ];
    }

    return [
        'revision' => onec_revision(),
        'generated_at' => now_str(),
        'price_types' => array_map(fn ($code, $name) => ['code' => $code, 'name' => $name], array_keys($data['price_types']), array_values($data['price_types'])),
        'warehouses' => array_map(fn ($code, $name) => ['code' => $code, 'name' => $name], array_keys($data['warehouses']), array_values($data['warehouses'])),
        'categories' => $categories,
        'products' => $products,
        'prices' => $prices,
        'stocks' => $stocks,
        'counterparties' => $counterparties,
        'orders' => $orders,
        'order_items' => $orderItems,
        'order_history' => $orderHistory,
        'payments' => $payments,
        'documents' => $documents,
    ];
}

/* ---- HTTP-адаптер к реальной 1С ------------------------------------------ */

function onec_http_request(string $method, string $path, ?array $body = null): array
{
    $cfg = onec_config();
    $url = rtrim((string) $cfg['url'], '/') . '/' . ltrim($path, '/');

    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_FOLLOWLOCATION => false,
    ];

    if ($cfg['login'] !== '' || $cfg['password'] !== '') {
        $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
        $options[CURLOPT_USERPWD] = $cfg['login'] . ':' . $cfg['password'];
    }

    if ($body !== null) {
        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers[] = 'Content-Type: application/json; charset=utf-8';
        $options[CURLOPT_POSTFIELDS] = $json;
    }

    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('Нет связи с 1С: ' . $error);
    }

    $decoded = json_decode((string) $response, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('1С вернула неожиданный ответ (HTTP ' . $status . ')');
    }
    if ($status >= 400 || (isset($decoded['ok']) && $decoded['ok'] === false)) {
        $message = (string) ($decoded['error'] ?? $decoded['message'] ?? ('HTTP ' . $status));
        throw new RuntimeException('1С: ' . $message);
    }

    return $decoded;
}

function onec_http_snapshot(): array
{
    $snapshot = onec_http_request('GET', 'snapshot');
    if (!isset($snapshot['revision'])) {
        throw new RuntimeException('В ответе 1С нет реквизита revision');
    }
    return $snapshot;
}

function onec_http_create_order(array $payload): array
{
    $response = onec_http_request('POST', 'order', $payload);
    if (!isset($response['order']['code'])) {
        throw new RuntimeException('1С не вернула номер созданного заказа');
    }
    return $response['order'];
}

/* ---- Создание заказа на сайте → в 1С ------------------------------------- */

/**
 * @param array{counterparty_code:string, delivery_method:string, warehouse_code:string, comment:string, items:array<int,array{product_code:string,qty:int}>} $payload
 */
function onec_create_order(array $payload): array
{
    if (onec_mode() === 'http') {
        return onec_http_create_order($payload);
    }
    return onec_create_order_builtin($payload);
}

function onec_create_order_builtin(array $payload): array
{
    $pdo = onec_db();
    $cpNum = (int) preg_replace('/\D+/', '', (string) $payload['counterparty_code']);
    $cp = onec_find_counterparty($cpNum);
    if (!$cp) {
        throw new RuntimeException('Контрагент не найден в 1С');
    }

    $items = [];
    $total = 0;
    foreach ($payload['items'] as $item) {
        $pid = (int) preg_replace('/\D+/', '', (string) $item['product_code']);
        $qty = max(1, min(9999, (int) $item['qty']));
        $product = onec_find_product($pid);
        if (!$product || (int) $product['is_active'] !== 1) {
            throw new RuntimeException('Товар не найден в 1С');
        }
        $priceStmt = $pdo->prepare('SELECT price FROM prices WHERE product_id = ? AND price_type = ?');
        $priceStmt->execute([$pid, $cp['price_type']]);
        $price = $priceStmt->fetchColumn();
        if ($price === false) {
            throw new RuntimeException('Для товара не задана цена в 1С: ' . $product['name']);
        }
        $price = (int) $price;
        $sum = $price * $qty;
        $total += $sum;
        $items[] = ['product' => $product, 'qty' => $qty, 'price' => $price, 'sum' => $sum];
    }

    if (!$items) {
        throw new RuntimeException('Заказ пуст');
    }

    $pdo->beginTransaction();
    try {
        $seq = onec_next_counter('order_seq', 1046);
        $number = 'ЗК-' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
        $now = now_str();

        $delivery = in_array($payload['delivery_method'] ?? 'pickup', ['pickup', 'delivery'], true) ? $payload['delivery_method'] : 'pickup';
        $warehouse = ($payload['warehouse_code'] ?? 'main') === 'north' ? 'north' : 'main';
        $comment = mb_substr(trim((string) ($payload['comment'] ?? '')), 0, 300);

        $pdo->prepare('INSERT INTO orders (number, counterparty_id, status, payment_status, paid_amount, delivery_method, warehouse_code, comment, total, source, created_at, updated_at)
            VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$number, $cpNum, 'new', 'unpaid', $delivery, $warehouse, $comment, $total, 'site', $now, $now]);
        $oid = (int) $pdo->lastInsertId();

        foreach ($items as $item) {
            $pdo->prepare('INSERT INTO order_items (order_id, product_id, article, name, unit, qty, price, sum) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$oid, $item['product']['id'], $item['product']['article'], $item['product']['name'], $item['product']['unit'], $item['qty'], $item['price'], $item['sum']]);
        }

        $pdo->prepare('INSERT INTO order_history (order_id, status, comment, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$oid, 'new', 'Заказ создан на сайте', $now]);

        // Заказ с сайта увеличивает задолженность контрагента (отсрочка платежа).
        $pdo->prepare('UPDATE counterparties SET debt = debt + ?, updated_at = ? WHERE id = ?')->execute([$total, $now, $cpNum]);

        onec_journal($pdo, 'order', 'o' . $oid, 'create', 'Создан заказ ' . $number . ' с сайта', $cp['name'] . ' · ' . format_money($total));

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['code' => 'o' . $oid, 'id' => $oid, 'number' => $number, 'total' => $total];
}

/* ---- Чтение и редактирование данных эмулятора 1С -------------------------- */

function onec_find_product(int $id): ?array
{
    $stmt = onec_db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function onec_product_by_article(string $article): ?array
{
    $stmt = onec_db()->prepare('SELECT * FROM products WHERE article = ?');
    $stmt->execute([$article]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function onec_product_full(int $id): ?array
{
    $pdo = onec_db();
    $product = onec_find_product($id);
    if (!$product) {
        return null;
    }

    $prices = [];
    $stmt = $pdo->prepare('SELECT price_type, price FROM prices WHERE product_id = ?');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $row) {
        $prices[$row['price_type']] = (int) $row['price'];
    }

    $stocks = [];
    $stmt = $pdo->prepare('SELECT warehouse_code, qty FROM stocks WHERE product_id = ?');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $row) {
        $stocks[$row['warehouse_code']] = (int) $row['qty'];
    }

    $product['prices'] = $prices;
    $product['stocks'] = $stocks;
    return $product;
}

function onec_find_counterparty(int $id): ?array
{
    $stmt = onec_db()->prepare('SELECT * FROM counterparties WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function onec_set_order_status(int $id, string $status): bool
{
    if (!array_key_exists($status, order_statuses())) {
        throw new RuntimeException('Неизвестный статус заказа');
    }
    $pdo = onec_db();
    $order = onec_find_order($id);
    if (!$order) {
        throw new RuntimeException('Заказ не найден');
    }
    if ($order['status'] === $status) {
        return false;
    }

    $pdo->beginTransaction();
    try {
        $now = now_str();
        $pdo->prepare('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?')->execute([$status, $now, $id]);
        $oldMeta = order_status_meta((string) $order['status']);
        $newMeta = order_status_meta($status);
        $comment = match ($status) {
            'processing' => 'Заказ принят в работу',
            'ready' => 'Заказ собран на складе',
            'shipped' => 'Заказ отгружен со склада',
            'canceled' => 'Заказ отменён',
            default => 'Статус изменён менеджером',
        };
        $pdo->prepare('INSERT INTO order_history (order_id, status, comment, created_at) VALUES (?, ?, ?, ?)')->execute([$id, $status, $comment, $now]);

        // При отгрузке 1С автоматически формирует УПД и товарную накладную.
        if ($status === 'shipped') {
            $hasDocs = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE order_id = ? AND type = 'waybill'");
            $hasDocs->execute([$id]);
            if ((int) $hasDocs->fetchColumn() === 0) {
                $updf = onec_next_counter('updf_seq', 318);
                $waybill = onec_next_counter('waybill_seq', 412);
                $invoiceNo = 'СЧ-' . str_pad($order['number'] !== '' ? (string) preg_replace('/\D+/', '', (string) $order['number']) : '0', 6, '0', STR_PAD_LEFT);
                $paid = $order['payment_status'] === 'paid';
                $existingInvoice = $pdo->prepare("SELECT number, status FROM documents WHERE order_id = ? AND type = 'invoice' LIMIT 1");
                $existingInvoice->execute([$id]);
                $invRow = $existingInvoice->fetch();
                if ($invRow) {
                    $pdo->prepare('UPDATE documents SET status = ? WHERE order_id = ? AND type = ?')->execute([$paid ? 'Оплачен' : 'Выставлен', $id, 'invoice']);
                } else {
                    $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$order['counterparty_id'], $id, 'invoice', $invoiceNo, date('Y-m-d'), (int) $order['total'], $paid ? 'Оплачен' : 'Выставлен']);
                }
                $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$order['counterparty_id'], $id, 'updf', 'УПД-' . str_pad((string) $updf, 6, '0', STR_PAD_LEFT), date('Y-m-d'), (int) $order['total'], 'Подписан']);
                $pdo->prepare('INSERT INTO documents (counterparty_id, order_id, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$order['counterparty_id'], $id, 'waybill', 'НК-' . str_pad((string) $waybill, 6, '0', STR_PAD_LEFT), date('Y-m-d'), (int) $order['total'], 'Отгружен']);
            }
        }

        onec_journal($pdo, 'order', 'o' . $id, 'status', 'Статус заказа ' . $order['number'] . ': ' . $oldMeta['short'] . ' → ' . $newMeta['short'], 'Изменение в 1С: ' . $order['number']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return true;
}

function onec_mark_order_paid(int $id): bool
{
    $pdo = onec_db();
    $order = onec_find_order($id);
    if (!$order) {
        throw new RuntimeException('Заказ не найден');
    }
    $remainder = (int) $order['total'] - (int) $order['paid_amount'];
    if ($remainder <= 0) {
        return false;
    }

    $pdo->beginTransaction();
    try {
        $now = now_str();
        $pdo->prepare("UPDATE orders SET payment_status = 'paid', paid_amount = total, updated_at = ? WHERE id = ?")->execute([$now, $id]);

        $paySeq = onec_next_counter('payment_seq', 780);
        $pdo->prepare('INSERT INTO payments (counterparty_id, order_id, date, amount, purpose, document_no) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$order['counterparty_id'], $id, date('Y-m-d'), $remainder, 'Оплата по заказу ' . $order['number'], 'ПП-' . str_pad((string) (700000 + $paySeq), 6, '0', STR_PAD_LEFT)]);

        $pdo->prepare('UPDATE counterparties SET debt = MAX(0, debt - ?), updated_at = ? WHERE id = ?')->execute([$remainder, $now, $order['counterparty_id']]);
        $pdo->prepare("UPDATE documents SET status = 'Оплачен' WHERE order_id = ? AND type = 'invoice'")->execute([$id]);
        $pdo->prepare('INSERT INTO order_history (order_id, status, comment, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$id, $order['status'], 'Заказ оплачен: ' . format_money($remainder), $now]);

        onec_journal($pdo, 'payment', 'o' . $id, 'payment', 'Заказ ' . $order['number'] . ' оплачен', 'Поступление ' . format_money($remainder) . ' на расчётный счёт');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return true;
}

function onec_find_order(int $id): ?array
{
    $stmt = onec_db()->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function onec_save_product(?int $id, array $data): int
{
    $pdo = onec_db();
    $data = onec_normalize_product($data);

    $articleStmt = $pdo->prepare('SELECT id FROM products WHERE article = ? AND id <> ?');
    $articleStmt->execute([$data['article'], $id ?? 0]);
    if ($articleStmt->fetchColumn() !== false) {
        throw new RuntimeException('Артикул «' . $data['article'] . '» уже используется другой позицией.');
    }

    $pdo->beginTransaction();
    try {
        $now = now_str();
        $details = [];

        if ($id === null) {
            $pdo->prepare('INSERT INTO products (article, name, brand, category_id, unit, short_desc, description, lead_days, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$data['article'], $data['name'], $data['brand'], $data['category_id'], $data['unit'], $data['short_desc'], $data['description'], $data['lead_days'], $data['is_active'], $now, $now]);
            $id = (int) $pdo->lastInsertId();

            foreach ($data['prices'] as $type => $price) {
                $pdo->prepare('INSERT INTO prices (product_id, price_type, price, updated_at) VALUES (?, ?, ?, ?)')->execute([$id, $type, $price, $now]);
            }
            foreach ($data['stocks'] as $wh => $qty) {
                $pdo->prepare('INSERT INTO stocks (product_id, warehouse_code, qty, updated_at) VALUES (?, ?, ?, ?)')->execute([$id, $wh, $qty, $now]);
            }

            onec_journal($pdo, 'product', 'p' . $id, 'create', 'Добавлена номенклатура: ' . $data['name'], 'Артикул ' . $data['article'] . ' · опт ' . format_money($data['prices']['opt'] ?? 0));
        } else {
            $old = onec_product_full($id);
            if (!$old) {
                throw new RuntimeException('Позиция не найдена.');
            }

            $pdo->prepare('UPDATE products SET article = ?, name = ?, brand = ?, category_id = ?, unit = ?, short_desc = ?, description = ?, lead_days = ?, is_active = ?, updated_at = ? WHERE id = ?')
                ->execute([$data['article'], $data['name'], $data['brand'], $data['category_id'], $data['unit'], $data['short_desc'], $data['description'], $data['lead_days'], $data['is_active'], $now, $id]);

            $cardChanged = false;
            foreach (['article' => 'артикул', 'name' => 'наименование', 'brand' => 'бренд', 'category_id' => 'категория', 'unit' => 'единица', 'short_desc' => 'краткое описание', 'description' => 'описание', 'lead_days' => 'срок поставки', 'is_active' => 'активность'] as $field => $label) {
                if ((string) $old[$field] !== (string) $data[$field]) {
                    $cardChanged = true;
                }
            }
            if ($cardChanged) {
                $details[] = 'Изменена карточка товара';
            }

            $priceTypes = seed_catalog_data()['price_types'];
            foreach ($priceTypes as $type => $typeName) {
                $newPrice = $data['prices'][$type] ?? 0;
                $oldPrice = (int) ($old['prices'][$type] ?? 0);
                if ($newPrice !== $oldPrice) {
                    $details[] = $typeName . ': ' . format_money($oldPrice) . ' → ' . format_money($newPrice);
                }
                if ($oldPrice !== $newPrice || !isset($old['prices'][$type])) {
                    $pdo->prepare('INSERT INTO prices (product_id, price_type, price, updated_at) VALUES (?, ?, ?, ?) ON CONFLICT(product_id, price_type) DO UPDATE SET price = excluded.price, updated_at = excluded.updated_at')
                        ->execute([$id, $type, $newPrice, $now]);
                }
            }

            $warehouses = seed_catalog_data()['warehouses'];
            foreach ($warehouses as $wh => $whName) {
                $newQty = $data['stocks'][$wh] ?? 0;
                $oldQty = (int) ($old['stocks'][$wh] ?? 0);
                if ($newQty !== $oldQty) {
                    $details[] = $whName . ': ' . $oldQty . ' → ' . $newQty . ' ' . $data['unit'];
                }
                if ($oldQty !== $newQty || !isset($old['stocks'][$wh])) {
                    $pdo->prepare('INSERT INTO stocks (product_id, warehouse_code, qty, updated_at) VALUES (?, ?, ?, ?) ON CONFLICT(product_id, warehouse_code) DO UPDATE SET qty = excluded.qty, updated_at = excluded.updated_at')
                        ->execute([$id, $wh, $newQty, $now]);
                }
            }

            if ($details) {
                onec_journal($pdo, 'product', 'p' . $id, 'update', 'Изменена позиция: ' . $data['name'], implode('; ', $details));
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $id;
}

function onec_normalize_product(array $data): array
{
    $prices = [];
    foreach (array_keys(seed_catalog_data()['price_types']) as $type) {
        $prices[$type] = max(0, (int) ($data['prices'][$type] ?? 0));
    }
    $stocks = [];
    foreach (array_keys(seed_catalog_data()['warehouses']) as $wh) {
        $stocks[$wh] = max(0, (int) ($data['stocks'][$wh] ?? 0));
    }

    return [
        'article' => mb_substr(trim((string) ($data['article'] ?? '')), 0, 60),
        'name' => mb_substr(trim((string) ($data['name'] ?? '')), 0, 200),
        'brand' => mb_substr(trim((string) ($data['brand'] ?? '')), 0, 80),
        'category_id' => max(1, (int) ($data['category_id'] ?? 1)),
        'unit' => mb_substr(trim((string) ($data['unit'] ?? 'шт')), 0, 20),
        'short_desc' => mb_substr(trim((string) ($data['short_desc'] ?? '')), 0, 300),
        'description' => mb_substr(trim((string) ($data['description'] ?? '')), 0, 2000),
        'lead_days' => max(0, min(365, (int) ($data['lead_days'] ?? 5))),
        'is_active' => !empty($data['is_active']) ? 1 : 0,
        'prices' => $prices,
        'stocks' => $stocks,
    ];
}

function onec_save_counterparty(int $id, array $data): void
{
    $pdo = onec_db();
    $old = onec_find_counterparty($id);
    if (!$old) {
        throw new RuntimeException('Контрагент не найден');
    }

    $clean = [
        'name' => mb_substr(trim((string) ($data['name'] ?? $old['name'])), 0, 200),
        'inn' => mb_substr(trim((string) ($data['inn'] ?? '')), 0, 20),
        'kpp' => mb_substr(trim((string) ($data['kpp'] ?? '')), 0, 20),
        'contact_name' => mb_substr(trim((string) ($data['contact_name'] ?? '')), 0, 120),
        'phone' => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 40),
        'email' => mb_substr(trim((string) ($data['email'] ?? '')), 0, 120),
        'price_type' => array_key_exists((string) ($data['price_type'] ?? ''), seed_catalog_data()['price_types']) ? (string) $data['price_type'] : $old['price_type'],
        'credit_limit' => max(0, (int) ($data['credit_limit'] ?? 0)),
        'debt' => max(0, (int) ($data['debt'] ?? 0)),
        'manager' => mb_substr(trim((string) ($data['manager'] ?? '')), 0, 120),
    ];

    $pdo->beginTransaction();
    try {
        $now = now_str();
        $pdo->prepare('UPDATE counterparties SET name = ?, inn = ?, kpp = ?, contact_name = ?, phone = ?, email = ?, price_type = ?, credit_limit = ?, debt = ?, manager = ?, updated_at = ? WHERE id = ?')
            ->execute([$clean['name'], $clean['inn'], $clean['kpp'], $clean['contact_name'], $clean['phone'], $clean['email'], $clean['price_type'], $clean['credit_limit'], $clean['debt'], $clean['manager'], $now, $id]);

        $details = [];
        $typeNames = seed_catalog_data()['price_types'];
        if ($old['price_type'] !== $clean['price_type']) {
            $details[] = 'Тип цен: ' . ($typeNames[$old['price_type']] ?? $old['price_type']) . ' → ' . ($typeNames[$clean['price_type']] ?? $clean['price_type']);
        }
        if ((int) $old['credit_limit'] !== $clean['credit_limit']) {
            $details[] = 'Кредитный лимит: ' . format_money((int) $old['credit_limit']) . ' → ' . format_money($clean['credit_limit']);
        }
        if ((int) $old['debt'] !== $clean['debt']) {
            $details[] = 'Задолженность: ' . format_money((int) $old['debt']) . ' → ' . format_money($clean['debt']);
        }
        if ($old['name'] !== $clean['name']) {
            $details[] = 'Наименование: ' . $old['name'] . ' → ' . $clean['name'];
        }
        if ($details) {
            onec_journal($pdo, 'counterparty', 'cp' . $id, 'update', 'Изменён контрагент: ' . $clean['name'], implode('; ', $details));
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
