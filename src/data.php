<?php
declare(strict_types=1);

/* ==========================================================================
   Запросы к данным сайта (синхронизированное зеркало 1С + корзина/заказы)
   ========================================================================== */

function price_type_name(string $code): string
{
    static $names = null;
    if ($names === null) {
        $names = [];
        foreach (db()->query('SELECT code, name FROM price_types') as $row) {
            $names[$row['code']] = $row['name'];
        }
        if (!$names) {
            $names = seed_catalog_data()['price_types'];
        }
    }
    return $names[$code] ?? $code;
}

function warehouses_map(): array
{
    $map = [];
    foreach (db()->query('SELECT code, name FROM warehouses ORDER BY sort, code') as $row) {
        $map[$row['code']] = $row['name'];
    }
    if (!$map) {
        $map = seed_catalog_data()['warehouses'];
    }
    return $map;
}

function categories_list(): array
{
    return db()->query('SELECT * FROM categories ORDER BY sort, code')->fetchAll();
}

function counterparty_by_code(string $code): ?array
{
    $stmt = db()->prepare('SELECT * FROM counterparties WHERE code = ?');
    $stmt->execute([$code]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function counterparties_list(): array
{
    return db()->query('SELECT * FROM counterparties ORDER BY name')->fetchAll();
}

/**
 * Какой тип цен показывать пользователю: дилеру — его тип цен из 1С,
 * остальным (гости, менеджеры) — базовый оптовый.
 */
function effective_price_type(?array $user): string
{
    if ($user && $user['role'] === 'dealer' && !empty($user['counterparty_code'])) {
        $cp = counterparty_by_code((string) $user['counterparty_code']);
        if ($cp && $cp['price_type'] !== '') {
            return (string) $cp['price_type'];
        }
    }
    return 'opt';
}

function effective_price_label(?array $user): string
{
    if ($user && $user['role'] === 'dealer') {
        return 'Ваша цена · ' . price_type_name(effective_price_type($user));
    }
    return 'Базовая оптовая цена';
}

/* ---- Каталог -------------------------------------------------------------- */

function catalog_products(array $filters, string $priceType): array
{
    $pdo = db();

    $pricesByType = [];
    foreach ($pdo->query('SELECT product_code, price_type, price FROM prices') as $row) {
        $pricesByType[$row['product_code']][$row['price_type']] = (int) $row['price'];
    }

    $stocksByProduct = [];
    foreach ($pdo->query('SELECT product_code, warehouse_code, qty FROM stocks') as $row) {
        $stocksByProduct[$row['product_code']][$row['warehouse_code']] = (int) $row['qty'];
    }

    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p JOIN categories c ON c.code = p.category_code
            WHERE p.is_active = 1 ORDER BY p.id';
    $items = [];
    $q = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');

    foreach ($pdo->query($sql) as $row) {
        $prices = $pricesByType[$row['code']] ?? [];
        $stocks = $stocksByProduct[$row['code']] ?? [];
        $row['my_price'] = (int) ($prices[$priceType] ?? $prices['opt'] ?? 0);
        $row['opt_price'] = (int) ($prices['opt'] ?? 0);
        $row['prices'] = $prices;
        $row['stocks'] = $stocks;
        $row['total_qty'] = array_sum($stocks);

        $cat = (string) ($filters['category'] ?? '');
        if ($cat !== '' && $row['category_slug'] !== $cat && $row['category_code'] !== $cat) {
            continue;
        }
        $brand = (string) ($filters['brand'] ?? '');
        if ($brand !== '' && $row['brand'] !== $brand) {
            continue;
        }
        if (!empty($filters['stock']) && $row['total_qty'] <= 0) {
            continue;
        }
        if ($q !== '') {
            $haystack = mb_strtolower($row['article'] . ' ' . $row['name'] . ' ' . $row['brand'] . ' ' . $row['short_desc'] . ' ' . $row['category_name'], 'UTF-8');
            if (mb_strpos($haystack, $q) === false) {
                continue;
            }
        }
        $items[] = $row;
    }

    $sort = (string) ($filters['sort'] ?? '');
    usort($items, function (array $a, array $b) use ($sort): int {
        return match ($sort) {
            'price_asc' => $a['my_price'] <=> $b['my_price'],
            'price_desc' => $b['my_price'] <=> $a['my_price'],
            'name' => strcmp(mb_strtolower($a['name']), mb_strtolower($b['name'])),
            'stock' => $b['total_qty'] <=> $a['total_qty'],
            default => $a['id'] <=> $b['id'],
        };
    });

    return $items;
}

function catalog_filters_data(): array
{
    $pdo = db();
    $categories = [];
    foreach ($pdo->query('SELECT c.code, c.name, c.slug, COUNT(p.id) AS cnt
        FROM categories c LEFT JOIN products p ON p.category_code = c.code AND p.is_active = 1
        GROUP BY c.code ORDER BY c.sort, c.code') as $row) {
        $categories[] = $row;
    }

    $brands = [];
    foreach ($pdo->query("SELECT brand, COUNT(*) AS cnt FROM products WHERE is_active = 1 AND brand <> '' GROUP BY brand ORDER BY brand") as $row) {
        $brands[] = $row;
    }

    return ['categories' => $categories, 'brands' => $brands];
}

function product_by_code(string $code): ?array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p JOIN categories c ON c.code = p.category_code
        WHERE p.code = ? AND p.is_active = 1');
    $stmt->execute([$code]);
    $product = $stmt->fetch();
    if (!$product) {
        return null;
    }

    $prices = [];
    $stmt = $pdo->prepare('SELECT price_type, price FROM prices WHERE product_code = ?');
    $stmt->execute([$code]);
    foreach ($stmt->fetchAll() as $row) {
        $prices[$row['price_type']] = (int) $row['price'];
    }

    $stocks = [];
    $stmt = $pdo->prepare('SELECT warehouse_code, qty FROM stocks WHERE product_code = ?');
    $stmt->execute([$code]);
    foreach ($stmt->fetchAll() as $row) {
        $stocks[$row['warehouse_code']] = (int) $row['qty'];
    }

    $product['prices'] = $prices;
    $product['stocks'] = $stocks;
    $product['total_qty'] = array_sum($stocks);
    return $product;
}

function related_products(array $product, string $priceType, int $limit = 4): array
{
    $all = catalog_products(['category' => $product['category_code']], $priceType);
    $result = [];
    foreach ($all as $item) {
        if ($item['code'] === $product['code']) {
            continue;
        }
        $result[] = $item;
        if (count($result) >= $limit) {
            break;
        }
    }
    return $result;
}

/* ---- Корзина -------------------------------------------------------------- */

function cart_count(array $user): int
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(qty), 0) FROM cart_items WHERE user_id = ?');
    $stmt->execute([(int) $user['id']]);
    return (int) $stmt->fetchColumn();
}

function cart_full(array $user): array
{
    $pdo = db();
    $priceType = effective_price_type($user);

    $stmt = $pdo->prepare('SELECT ci.product_code, ci.qty, p.name, p.article, p.unit, p.brand, p.lead_days, c.slug AS category_slug, c.name AS category_name, c.code AS category_code
        FROM cart_items ci
        LEFT JOIN products p ON p.code = ci.product_code
        LEFT JOIN categories c ON c.code = p.category_code
        WHERE ci.user_id = ? ORDER BY ci.added_at, ci.product_code');
    $stmt->execute([(int) $user['id']]);

    $items = [];
    $subtotal = 0;
    $positions = 0;
    $units = 0;

    foreach ($stmt->fetchAll() as $row) {
        if ($row['name'] === null) {
            continue;
        }
        $priceStmt = $pdo->prepare('SELECT price FROM prices WHERE product_code = ? AND price_type = ?');
        $priceStmt->execute([$row['product_code'], $priceType]);
        $price = $priceStmt->fetchColumn();
        if ($price === false) {
            $priceStmt->execute([$row['product_code'], 'opt']);
            $price = $priceStmt->fetchColumn();
        }
        $price = (int) ($price ?: 0);

        $stockStmt = $pdo->prepare('SELECT COALESCE(SUM(qty), 0) FROM stocks WHERE product_code = ?');
        $stockStmt->execute([$row['product_code']]);
        $totalQty = (int) $stockStmt->fetchColumn();

        $qty = (int) $row['qty'];
        $sum = $price * $qty;
        $subtotal += $sum;
        $positions++;
        $units += $qty;

        $row['qty'] = $qty;
        $row['price'] = $price;
        $row['sum'] = $sum;
        $row['total_stock'] = $totalQty;
        $row['stock_meta'] = stock_meta($totalQty, (int) $row['lead_days']);
        $items[] = $row;
    }

    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'positions' => $positions,
        'units' => $units,
        'price_type' => $priceType,
        'price_type_name' => price_type_name($priceType),
    ];
}

/* ---- Заказы --------------------------------------------------------------- */

function orders_for_user(array $user, array $filters = []): array
{
    $pdo = db();
    $where = [];
    $params = [];

    if ($user['role'] === 'dealer') {
        $where[] = 'o.counterparty_code = ?';
        $params[] = (string) $user['counterparty_code'];
    } elseif (!empty($filters['client'])) {
        $where[] = 'o.counterparty_code = ?';
        $params[] = (string) $filters['client'];
    }

    $status = (string) ($filters['status'] ?? '');
    if ($status !== '' && array_key_exists($status, order_statuses())) {
        $where[] = 'o.status = ?';
        $params[] = $status;
    }

    $sql = 'SELECT o.*, cp.name AS counterparty_name,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_code = o.code) AS items_count
            FROM orders o LEFT JOIN counterparties cp ON cp.code = o.counterparty_code';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $q = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');
    if ($q !== '') {
        $rows = array_values(array_filter($rows, function (array $row) use ($q): bool {
            $haystack = mb_strtolower($row['number'] . ' ' . ($row['counterparty_name'] ?? '') . ' ' . $row['comment'], 'UTF-8');
            return mb_strpos($haystack, $q) !== false;
        }));
    }

    return $rows;
}

function order_full(int $id): ?array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT o.*, cp.name AS counterparty_name, cp.inn AS cp_inn, cp.kpp AS cp_kpp, cp.price_type AS cp_price_type, cp.manager AS cp_manager, cp.phone AS cp_phone, cp.email AS cp_email
        FROM orders o LEFT JOIN counterparties cp ON cp.code = o.counterparty_code WHERE o.id = ?');
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_code = ? ORDER BY id');
    $stmt->execute([$order['code']]);
    $order['items'] = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM order_history WHERE order_code = ? ORDER BY created_at, id');
    $stmt->execute([$order['code']]);
    $order['history'] = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM payments WHERE order_code = ? ORDER BY date, id');
    $stmt->execute([$order['code']]);
    $order['payments'] = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM documents WHERE order_code = ? ORDER BY date, id');
    $stmt->execute([$order['code']]);
    $order['documents'] = $stmt->fetchAll();

    return $order;
}

function order_belongs_to_user(array $order, array $user): bool
{
    if ($user['role'] !== 'dealer') {
        return true;
    }
    return (string) $order['counterparty_code'] === (string) $user['counterparty_code'];
}

/* ---- Финансы дилера ------------------------------------------------------- */

function dealer_finance(string $cpCode): array
{
    $pdo = db();
    $cp = counterparty_by_code($cpCode);

    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS total, COALESCE(SUM(paid_amount), 0) AS paid
        FROM orders WHERE counterparty_code = ? AND status <> 'canceled'");
    $stmt->execute([$cpCode]);
    $summary = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE counterparty_code = ? AND status <> 'canceled' AND total > paid_amount ORDER BY created_at DESC");
    $stmt->execute([$cpCode]);
    $unpaidOrders = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT p.*, o.number AS order_number FROM payments p LEFT JOIN orders o ON o.code = p.order_code WHERE p.counterparty_code = ? ORDER BY p.date DESC, p.id DESC');
    $stmt->execute([$cpCode]);
    $payments = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT d.*, o.number AS order_number, o.id AS order_local_id FROM documents d LEFT JOIN orders o ON o.code = d.order_code WHERE d.counterparty_code = ? ORDER BY d.date DESC, d.id DESC');
    $stmt->execute([$cpCode]);
    $documents = $stmt->fetchAll();

    $limit = (int) ($cp['credit_limit'] ?? 0);
    $debt = (int) ($cp['debt'] ?? 0);

    return [
        'counterparty' => $cp,
        'orders_count' => (int) $summary['cnt'],
        'orders_total' => (int) $summary['total'],
        'orders_paid' => (int) $summary['paid'],
        'debt' => $debt,
        'credit_limit' => $limit,
        'available' => max(0, $limit - $debt),
        'unpaid_orders' => $unpaidOrders,
        'payments' => $payments,
        'documents' => $documents,
    ];
}

/* ---- Лента изменений из 1С ------------------------------------------------ */

function feed_for_user(array $user, int $limit = 10): array
{
    $pdo = db();
    $where = [];
    $params = [];

    if ($user['role'] === 'dealer') {
        $pt = effective_price_type($user);
        $cp = (string) $user['counterparty_code'];
        $where[] = '(counterparty_code IS NULL OR counterparty_code = ?)';
        $params[] = $cp;
        $where[] = '(price_type IS NULL OR price_type = ?)';
        $params[] = $pt;
    }

    $sql = 'SELECT * FROM feed_events' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function feed_kind_meta(string $kind): array
{
    return match ($kind) {
        'price' => ['icon' => 'tag', 'class' => 'feed--price'],
        'stock' => ['icon' => 'warehouse', 'class' => 'feed--stock'],
        'product' => ['icon' => 'box', 'class' => 'feed--product'],
        'order', 'order_status' => ['icon' => 'orders', 'class' => 'feed--order'],
        'payment', 'payment_in', 'debt' => ['icon' => 'wallet', 'class' => 'feed--payment'],
        'document' => ['icon' => 'file', 'class' => 'feed--doc'],
        'counterparty' => ['icon' => 'building', 'class' => 'feed--counterparty'],
        default => ['icon' => 'spark', 'class' => 'feed--other'],
    };
}

/* ---- Пользователи и заявки ------------------------------------------------ */

function users_list(): array
{
    return db()->query('SELECT * FROM users ORDER BY role, full_name')->fetchAll();
}

function leads_list(): array
{
    return db()->query('SELECT * FROM leads ORDER BY CASE WHEN status = \'new\' THEN 0 ELSE 1 END, created_at DESC')->fetchAll();
}

function sync_log_list(int $limit = 15): array
{
    return db()->query('SELECT * FROM sync_log ORDER BY id DESC LIMIT ' . max(1, $limit))->fetchAll();
}

/* ---- Админ-функции эмулятора 1С ------------------------------------------- */

function onec_admin_stats(): array
{
    $pdo = onec_db();
    $sum = fn (string $sql): int => (int) $pdo->query($sql)->fetchColumn();

    return [
        'products' => $sum('SELECT COUNT(*) FROM products'),
        'products_active' => $sum('SELECT COUNT(*) FROM products WHERE is_active = 1'),
        'prices' => $sum('SELECT COUNT(*) FROM prices'),
        'stock_total' => $sum('SELECT COALESCE(SUM(qty), 0) FROM stocks'),
        'counterparties' => $sum('SELECT COUNT(*) FROM counterparties'),
        'orders' => $sum('SELECT COUNT(*) FROM orders'),
        'orders_active' => $sum("SELECT COUNT(*) FROM orders WHERE status NOT IN ('shipped', 'canceled')"),
        'orders_site' => $sum("SELECT COUNT(*) FROM orders WHERE source = 'site'"),
        'debt_total' => $sum('SELECT COALESCE(SUM(debt), 0) FROM counterparties'),
        'revision' => onec_revision(),
        'journal' => $sum('SELECT COUNT(*) FROM change_log'),
    ];
}

function onec_admin_products(?string $q = null): array
{
    $pdo = onec_db();
    $prices = [];
    foreach ($pdo->query('SELECT product_id, price_type, price FROM prices') as $row) {
        $prices[$row['product_id']][$row['price_type']] = (int) $row['price'];
    }
    $stocks = [];
    foreach ($pdo->query('SELECT product_id, warehouse_code, qty FROM stocks') as $row) {
        $stocks[$row['product_id']][$row['warehouse_code']] = (int) $row['qty'];
    }
    $categories = [];
    foreach ($pdo->query('SELECT id, name FROM categories') as $row) {
        $categories[$row['id']] = $row['name'];
    }

    $q = $q !== null ? mb_strtolower(trim($q), 'UTF-8') : '';
    $result = [];
    foreach ($pdo->query('SELECT * FROM products ORDER BY id') as $row) {
        if ($q !== '') {
            $haystack = mb_strtolower($row['article'] . ' ' . $row['name'] . ' ' . $row['brand'], 'UTF-8');
            if (mb_strpos($haystack, $q) === false) {
                continue;
            }
        }
        $row['prices'] = $prices[$row['id']] ?? [];
        $row['stocks'] = $stocks[$row['id']] ?? [];
        $row['category_name'] = $categories[$row['category_id']] ?? '—';
        $row['total_qty'] = array_sum($row['stocks']);
        $result[] = $row;
    }
    return $result;
}

function onec_admin_counterparties(): array
{
    $pdo = onec_db();
    $counts = [];
    foreach ($pdo->query('SELECT counterparty_id, COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS total FROM orders GROUP BY counterparty_id') as $row) {
        $counts[$row['counterparty_id']] = $row;
    }
    $result = [];
    foreach ($pdo->query('SELECT * FROM counterparties ORDER BY id') as $row) {
        $row['orders_count'] = (int) ($counts[$row['id']]['cnt'] ?? 0);
        $row['orders_total'] = (int) ($counts[$row['id']]['total'] ?? 0);
        $result[] = $row;
    }
    return $result;
}

function onec_admin_orders(?string $status = null, ?string $q = null): array
{
    $pdo = onec_db();
    $sql = 'SELECT o.*, cp.name AS counterparty_name,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
            FROM orders o LEFT JOIN counterparties cp ON cp.id = o.counterparty_id';
    $params = [];
    if ($status !== null && $status !== '' && array_key_exists($status, order_statuses())) {
        $sql .= ' WHERE o.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY o.created_at DESC, o.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $q = $q !== null ? mb_strtolower(trim($q), 'UTF-8') : '';
    if ($q !== '') {
        $rows = array_values(array_filter($rows, function (array $row) use ($q): bool {
            $haystack = mb_strtolower($row['number'] . ' ' . ($row['counterparty_name'] ?? '') . ' ' . $row['comment'], 'UTF-8');
            return mb_strpos($haystack, $q) !== false;
        }));
    }
    return $rows;
}

function onec_order_full(int $id): ?array
{
    $pdo = onec_db();
    $stmt = $pdo->prepare('SELECT o.*, cp.name AS counterparty_name, cp.price_type AS cp_price_type, cp.debt AS cp_debt, cp.credit_limit AS cp_credit_limit, cp.manager AS cp_manager
        FROM orders o LEFT JOIN counterparties cp ON cp.id = o.counterparty_id WHERE o.id = ?');
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $stmt->execute([$id]);
    $order['items'] = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM order_history WHERE order_id = ? ORDER BY created_at, id');
    $stmt->execute([$id]);
    $order['history'] = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY date, id');
    $stmt->execute([$id]);
    $order['payments'] = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM documents WHERE order_id = ? ORDER BY date, id');
    $stmt->execute([$id]);
    $order['documents'] = $stmt->fetchAll();

    return $order;
}

function onec_journal_entries(int $limit = 60): array
{
    return onec_db()->query('SELECT * FROM change_log ORDER BY id DESC LIMIT ' . max(1, $limit))->fetchAll();
}

function onec_emulator_order_url(string $orderCode): ?string
{
    if (preg_match('/^o(\d+)$/', $orderCode, $m)) {
        return '/1c/orders/' . $m[1];
    }
    return null;
}

function onec_emulator_product_url(string $productCode): ?string
{
    if (preg_match('/^p(\d+)$/', $productCode, $m)) {
        return '/1c/products/' . $m[1];
    }
    return null;
}
