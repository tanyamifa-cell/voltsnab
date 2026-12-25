<?php
declare(strict_types=1);

/* ==========================================================================
   Синхронизация: 1С → сайт (каталог, цены, остатки, контрагенты, заказы,
   оплаты, документы) + лента изменений + заказ сайта → 1С.
   ========================================================================== */

function sync_state(): array
{
    $state = [];
    foreach (db()->query('SELECT key, value FROM sync_state') as $row) {
        $state[$row['key']] = $row['value'];
    }
    return $state;
}

function sync_state_set(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO sync_state (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$key, $value]);
}

function sync_info(): array
{
    $state = sync_state();
    $revision = (int) ($state['revision'] ?? 0);
    $lastSync = $state['last_sync_at'] ?? null;

    return [
        'ok' => ($state['last_error'] ?? '') === '',
        'mode' => onec_mode(),
        'revision' => $revision,
        'last_sync_at' => $lastSync,
        'last_checked_at' => $state['last_checked_at'] ?? null,
        'last_sync_ms' => (int) ($state['last_sync_ms'] ?? 0),
        'last_error' => $state['last_error'] ?? '',
        'stats' => site_stats(),
    ];
}

function site_stats(): array
{
    $pdo = db();
    return [
        'products' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
        'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
        'brands' => (int) $pdo->query("SELECT COUNT(DISTINCT brand) FROM products WHERE is_active = 1 AND brand <> ''")->fetchColumn(),
        'counterparties' => (int) $pdo->query('SELECT COUNT(*) FROM counterparties')->fetchColumn(),
        'orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        'active_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('shipped', 'canceled')")->fetchColumn(),
        'debt_total' => (int) $pdo->query('SELECT COALESCE(SUM(debt), 0) FROM counterparties')->fetchColumn(),
    ];
}

/**
 * Синхронизация по требованию с троттлингом (вызывается на каждом запросе
 * к сайту и из /api/sync).
 */
function sync_maybe(): array
{
    $state = sync_state();
    $lastChecked = (int) ($state['last_checked_ts'] ?? 0);
    if ($lastChecked > 0 && (time() - $lastChecked) < 1) {
        return ['ok' => ($state['last_error'] ?? '') === '', 'changed' => false, 'revision' => (int) ($state['revision'] ?? 0), 'throttled' => true];
    }
    return sync_run('auto');
}

function sync_run(string $trigger = 'auto', bool $force = false): array
{
    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0775, true);
    }

    $lock = @fopen(SYNC_LOCK_PATH, 'c+');
    if ($lock === false) {
        return ['ok' => false, 'changed' => false, 'error' => 'Не удалось открыть файл блокировки синхронизации'];
    }

    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        return ['ok' => false, 'changed' => false, 'error' => 'Не удалось получить блокировку синхронизации'];
    }

    $started = microtime(true);
    try {
        $state = sync_state();
        $lastChecked = (int) ($state['last_checked_ts'] ?? 0);
        if (!$force && $trigger === 'auto' && $lastChecked > 0 && (time() - $lastChecked) < 1) {
            return ['ok' => true, 'changed' => false, 'revision' => (int) ($state['revision'] ?? 0)];
        }

        $snapshot = onec_snapshot();
        $revision = (int) ($snapshot['revision'] ?? 0);
        $previousRevision = (int) ($state['revision'] ?? -1);
        $initial = ($state['last_sync_at'] ?? '') === '';
        $now = now_str();

        if (!$initial && $revision === $previousRevision && !$force) {
            sync_state_set('last_checked_ts', (string) time());
            sync_state_set('last_checked_at', $now);
            if (($state['last_error'] ?? '') !== '') {
                sync_state_set('last_error', '');
            }
            return ['ok' => true, 'changed' => false, 'revision' => $revision, 'last_sync_at' => $state['last_sync_at'] ?? null];
        }

        if ($initial && !$force && $revision === $previousRevision) {
            // Первичная инициализация уже выполнена.
            sync_state_set('last_checked_ts', (string) time());
            sync_state_set('last_checked_at', $now);
            return ['ok' => true, 'changed' => false, 'revision' => $revision, 'last_sync_at' => $state['last_sync_at'] ?? null];
        }

        $stats = sync_apply($snapshot, $initial, $revision, $now);
        $duration = max(1, (int) round((microtime(true) - $started) * 1000));

        sync_state_set('revision', (string) $revision);
        sync_state_set('last_sync_at', $now);
        sync_state_set('last_checked_at', $now);
        sync_state_set('last_checked_ts', (string) time());
        sync_state_set('last_sync_ms', (string) $duration);
        sync_state_set('last_error', '');

        $summaryParts = [];
        if ($stats['products'] > 0) {
            $summaryParts[] = 'номенклатура: ' . $stats['products'];
        }
        if ($stats['prices'] > 0) {
            $summaryParts[] = 'цены: ' . $stats['prices'];
        }
        if ($stats['stocks'] > 0) {
            $summaryParts[] = 'остатки: ' . $stats['stocks'];
        }
        if ($stats['counterparties'] > 0) {
            $summaryParts[] = 'контрагенты: ' . $stats['counterparties'];
        }
        if ($stats['orders'] > 0) {
            $summaryParts[] = 'заказы: ' . $stats['orders'];
        }
        if ($stats['payments'] > 0) {
            $summaryParts[] = 'оплаты: ' . $stats['payments'];
        }
        if ($stats['documents'] > 0) {
            $summaryParts[] = 'документы: ' . $stats['documents'];
        }
        $summary = $initial
            ? 'Первичная загрузка из 1С: ' . implode(', ', $summaryParts)
            : ($summaryParts ? 'Изменения из 1С: ' . implode(', ', $summaryParts) : 'Изменений нет');

        db()->prepare('INSERT INTO sync_log (run_at, revision, duration_ms, source, summary, changes_count) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$now, $revision, $duration, $trigger, $summary, $stats['changes']]);

        // В журнале держим последние 60 запусков.
        db()->exec('DELETE FROM sync_log WHERE id NOT IN (SELECT id FROM sync_log ORDER BY id DESC LIMIT 60)');

        return [
            'ok' => true,
            'changed' => !$initial,
            'initial' => $initial,
            'revision' => $revision,
            'last_sync_at' => $now,
            'duration_ms' => $duration,
            'stats' => $stats,
        ];
    } catch (Throwable $e) {
        $now = now_str();
        sync_state_set('last_checked_ts', (string) time());
        sync_state_set('last_checked_at', $now);
        sync_state_set('last_error', $e->getMessage());

        return ['ok' => false, 'changed' => false, 'error' => $e->getMessage(), 'revision' => (int) (sync_state()['revision'] ?? 0)];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function sync_apply(array $snapshot, bool $initial, int $revision, string $now): array
{
    $pdo = db();
    $stats = ['products' => 0, 'prices' => 0, 'stocks' => 0, 'counterparties' => 0, 'orders' => 0, 'payments' => 0, 'documents' => 0, 'changes' => 0];

    $priceTypeNames = [];
    foreach ($snapshot['price_types'] ?? [] as $pt) {
        $priceTypeNames[$pt['code']] = $pt['name'];
    }
    $warehouseNames = [];
    foreach ($snapshot['warehouses'] ?? [] as $wh) {
        $warehouseNames[$wh['code']] = $wh['name'];
    }

    $pdo->beginTransaction();
    try {
        /* ---- Справочники: типы цен, склады, категории --------------------- */
        $stmt = $pdo->prepare('INSERT INTO price_types (code, name, sort) VALUES (?, ?, ?) ON CONFLICT(code) DO UPDATE SET name = excluded.name, sort = excluded.sort');
        foreach ($snapshot['price_types'] ?? [] as $i => $pt) {
            $stmt->execute([$pt['code'], $pt['name'], (int) ($pt['sort'] ?? $i)]);
        }

        $stmt = $pdo->prepare('INSERT INTO warehouses (code, name, sort) VALUES (?, ?, ?) ON CONFLICT(code) DO UPDATE SET name = excluded.name, sort = excluded.sort');
        foreach ($snapshot['warehouses'] ?? [] as $i => $wh) {
            $stmt->execute([$wh['code'], $wh['name'], (int) ($wh['sort'] ?? $i)]);
        }

        $stmt = $pdo->prepare('INSERT INTO categories (code, name, slug, sort) VALUES (?, ?, ?, ?) ON CONFLICT(code) DO UPDATE SET name = excluded.name, slug = excluded.slug, sort = excluded.sort');
        foreach ($snapshot['categories'] ?? [] as $i => $cat) {
            $stmt->execute([$cat['id'], $cat['name'], $cat['slug'], (int) ($cat['sort'] ?? $i)]);
        }

        /* ---- Номенклатура -------------------------------------------------- */
        $existingProducts = [];
        foreach ($pdo->query('SELECT * FROM products') as $row) {
            $existingProducts[$row['code']] = $row;
        }

        $snapshotProductCodes = [];
        foreach ($snapshot['products'] ?? [] as $p) {
            $code = (string) $p['id'];
            $snapshotProductCodes[$code] = true;
            $fields = [
                'article' => (string) $p['article'],
                'name' => (string) $p['name'],
                'brand' => (string) ($p['brand'] ?? ''),
                'category_code' => (string) $p['category_id'],
                'unit' => (string) ($p['unit'] ?? 'шт'),
                'short_desc' => (string) ($p['short_desc'] ?? ''),
                'description' => (string) ($p['description'] ?? ''),
                'lead_days' => (int) ($p['lead_days'] ?? 5),
                'is_active' => (int) ($p['is_active'] ?? 1),
                'updated_at' => (string) ($p['updated_at'] ?? ''),
            ];

            if (!isset($existingProducts[$code])) {
                $stmt = $pdo->prepare('INSERT INTO products (code, article, name, brand, category_code, unit, short_desc, description, lead_days, is_active, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $fields['article'], $fields['name'], $fields['brand'], $fields['category_code'], $fields['unit'], $fields['short_desc'], $fields['description'], $fields['lead_days'], $fields['is_active'], $fields['updated_at']]);
                $stats['products']++;
                $stats['changes']++;
                if (!$initial) {
                    feed_add('product', 'Новая позиция в 1С: ' . $fields['name'], 'Артикул ' . $fields['article'] . ' · ' . $fields['brand'], $code, null, null, null, $revision, $now);
                }
            } else {
                $old = $existingProducts[$code];
                $changed = false;
                foreach ($fields as $field => $value) {
                    if ((string) $old[$field] !== (string) $value) {
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    $stmt = $pdo->prepare('UPDATE products SET article = ?, name = ?, brand = ?, category_code = ?, unit = ?, short_desc = ?, description = ?, lead_days = ?, is_active = ?, updated_at = ? WHERE code = ?');
                    $stmt->execute([$fields['article'], $fields['name'], $fields['brand'], $fields['category_code'], $fields['unit'], $fields['short_desc'], $fields['description'], $fields['lead_days'], $fields['is_active'], $fields['updated_at'], $code]);
                    $stats['products']++;
                    $stats['changes']++;
                    if (!$initial && $old['name'] !== $fields['name']) {
                        feed_add('product', 'Изменена карточка: ' . $fields['name'], 'Было: ' . $old['name'], $code, null, null, null, $revision, $now);
                    }
                }
            }
        }

        // Позиции, исчезнувшие из 1С, снимаем с публикации.
        if ($snapshotProductCodes) {
            $placeholders = implode(',', array_fill(0, count($snapshotProductCodes), '?'));
            $pdo->prepare("UPDATE products SET is_active = 0 WHERE code NOT IN ($placeholders) AND is_active = 1")->execute(array_keys($snapshotProductCodes));
        }

        /* ---- Цены ---------------------------------------------------------- */
        $oldPrices = [];
        foreach ($pdo->query('SELECT product_code, price_type, price FROM prices') as $row) {
            $oldPrices[$row['product_code'] . '|' . $row['price_type']] = (int) $row['price'];
        }
        $productNames = [];
        foreach ($pdo->query('SELECT code, name, unit FROM products') as $row) {
            $productNames[$row['code']] = $row;
        }

        $seenPrices = [];
        $upsertPrice = $pdo->prepare('INSERT INTO prices (product_code, price_type, price, updated_at) VALUES (?, ?, ?, ?)
            ON CONFLICT(product_code, price_type) DO UPDATE SET price = excluded.price, updated_at = excluded.updated_at');
        foreach ($snapshot['prices'] ?? [] as $pr) {
            $productCode = (string) $pr['product_id'];
            $type = (string) $pr['price_type'];
            $key = $productCode . '|' . $type;
            $seenPrices[$key] = true;
            $newPrice = (int) $pr['price'];
            $updatedAt = (string) ($pr['updated_at'] ?? $now);
            $oldPrice = $oldPrices[$key] ?? null;

            if ($oldPrice === null) {
                $upsertPrice->execute([$productCode, $type, $newPrice, $updatedAt]);
                $stats['prices']++;
                $stats['changes']++;
                if (!$initial && isset($productNames[$productCode]) && isset($oldPrices[$productCode . '|opt']) === false) {
                    // Для только что добавленной позиции отдельное событие о цене не нужно.
                }
            } elseif ($oldPrice !== $newPrice) {
                $upsertPrice->execute([$productCode, $type, $newPrice, $updatedAt]);
                $stats['prices']++;
                $stats['changes']++;
                if (!$initial && isset($productNames[$productCode])) {
                    $typeName = $priceTypeNames[$type] ?? $type;
                    feed_add(
                        'price',
                        'Цена обновлена: ' . $productNames[$productCode]['name'],
                        $typeName . ': ' . format_money($oldPrice) . ' → ' . format_money($newPrice),
                        $productCode,
                        $type,
                        null,
                        null,
                        $revision,
                        $now
                    );
                }
            }
        }
        foreach ($oldPrices as $key => $unused) {
            if (!isset($seenPrices[$key])) {
                [$productCode, $type] = explode('|', $key, 2);
                $pdo->prepare('DELETE FROM prices WHERE product_code = ? AND price_type = ?')->execute([$productCode, $type]);
            }
        }

        /* ---- Остатки по складам -------------------------------------------- */
        $oldStocks = [];
        foreach ($pdo->query('SELECT product_code, warehouse_code, qty FROM stocks') as $row) {
            $oldStocks[$row['product_code'] . '|' . $row['warehouse_code']] = (int) $row['qty'];
        }
        $seenStocks = [];
        $stockDiffs = [];
        $upsertStock = $pdo->prepare('INSERT INTO stocks (product_code, warehouse_code, qty, updated_at) VALUES (?, ?, ?, ?)
            ON CONFLICT(product_code, warehouse_code) DO UPDATE SET qty = excluded.qty, updated_at = excluded.updated_at');
        foreach ($snapshot['stocks'] ?? [] as $st) {
            $productCode = (string) $st['product_id'];
            $wh = (string) $st['warehouse_code'];
            $key = $productCode . '|' . $wh;
            $seenStocks[$key] = true;
            $newQty = (int) $st['qty'];
            $updatedAt = (string) ($st['updated_at'] ?? $now);
            $oldQty = $oldStocks[$key] ?? null;

            if ($oldQty === null) {
                $upsertStock->execute([$productCode, $wh, $newQty, $updatedAt]);
                $stats['stocks']++;
                $stats['changes']++;
            } elseif ($oldQty !== $newQty) {
                $upsertStock->execute([$productCode, $wh, $newQty, $updatedAt]);
                $stats['stocks']++;
                $stats['changes']++;
                $stockDiffs[$productCode][] = ($warehouseNames[$wh] ?? $wh) . ': ' . $oldQty . ' → ' . $newQty . ' ' . ($productNames[$productCode]['unit'] ?? '');
            }
        }
        foreach ($oldStocks as $key => $unused) {
            if (!isset($seenStocks[$key])) {
                [$productCode, $wh] = explode('|', $key, 2);
                $pdo->prepare('DELETE FROM stocks WHERE product_code = ? AND warehouse_code = ?')->execute([$productCode, $wh]);
            }
        }
        if (!$initial) {
            foreach ($stockDiffs as $productCode => $parts) {
                if (isset($productNames[$productCode])) {
                    feed_add('stock', 'Остаток обновлён: ' . $productNames[$productCode]['name'], implode('; ', $parts), $productCode, null, null, null, $revision, $now);
                }
            }
        }

        /* ---- Контрагенты ---------------------------------------------------- */
        $oldCounterparties = [];
        foreach ($pdo->query('SELECT * FROM counterparties') as $row) {
            $oldCounterparties[$row['code']] = $row;
        }
        $cpNames = [];
        $upsertCp = $pdo->prepare('INSERT INTO counterparties (code, name, inn, kpp, contact_name, phone, email, price_type, credit_limit, debt, manager, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(code) DO UPDATE SET name = excluded.name, inn = excluded.inn, kpp = excluded.kpp, contact_name = excluded.contact_name,
                phone = excluded.phone, email = excluded.email, price_type = excluded.price_type, credit_limit = excluded.credit_limit,
                debt = excluded.debt, manager = excluded.manager, updated_at = excluded.updated_at');
        foreach ($snapshot['counterparties'] ?? [] as $cp) {
            $code = (string) $cp['code'];
            $cpNames[$code] = (string) $cp['name'];
            $new = [
                'name' => (string) $cp['name'], 'inn' => (string) ($cp['inn'] ?? ''), 'kpp' => (string) ($cp['kpp'] ?? ''),
                'contact_name' => (string) ($cp['contact_name'] ?? ''), 'phone' => (string) ($cp['phone'] ?? ''), 'email' => (string) ($cp['email'] ?? ''),
                'price_type' => (string) ($cp['price_type'] ?? 'opt'), 'credit_limit' => (int) ($cp['credit_limit'] ?? 0),
                'debt' => (int) ($cp['debt'] ?? 0), 'manager' => (string) ($cp['manager'] ?? ''), 'updated_at' => (string) ($cp['updated_at'] ?? ''),
            ];

            if (!isset($oldCounterparties[$code])) {
                $upsertCp->execute([$code, $new['name'], $new['inn'], $new['kpp'], $new['contact_name'], $new['phone'], $new['email'], $new['price_type'], $new['credit_limit'], $new['debt'], $new['manager'], $new['updated_at']]);
                $stats['counterparties']++;
                $stats['changes']++;
                if (!$initial) {
                    feed_add('counterparty', 'Новый контрагент в 1С: ' . $new['name'], 'Тип цен: ' . ($priceTypeNames[$new['price_type']] ?? $new['price_type']), $code, null, $code, null, $revision, $now);
                }
            } else {
                $old = $oldCounterparties[$code];
                $changed = false;
                foreach ($new as $field => $value) {
                    if ((string) $old[$field] !== (string) $value) {
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    $upsertCp->execute([$code, $new['name'], $new['inn'], $new['kpp'], $new['contact_name'], $new['phone'], $new['email'], $new['price_type'], $new['credit_limit'], $new['debt'], $new['manager'], $new['updated_at']]);
                    $stats['counterparties']++;
                    $stats['changes']++;
                    if (!$initial) {
                        if ((string) $old['price_type'] !== $new['price_type']) {
                            feed_add('counterparty', 'Изменены условия: ' . $new['name'], 'Тип цен: ' . ($priceTypeNames[$old['price_type']] ?? $old['price_type']) . ' → ' . ($priceTypeNames[$new['price_type']] ?? $new['price_type']), $code, null, $code, null, $revision, $now);
                        }
                        if ((int) $old['credit_limit'] !== $new['credit_limit']) {
                            feed_add('counterparty', 'Изменён кредитный лимит: ' . $new['name'], format_money((int) $old['credit_limit']) . ' → ' . format_money($new['credit_limit']), $code, null, $code, null, $revision, $now);
                        }
                        if ((int) $old['debt'] !== $new['debt']) {
                            feed_add('debt', 'Задолженность обновлена: ' . $new['name'], format_money((int) $old['debt']) . ' → ' . format_money($new['debt']), $code, null, $code, null, $revision, $now);
                        }
                    }
                }
            }
        }

        /* ---- Заказы, строки, история --------------------------------------- */
        $oldOrders = [];
        foreach ($pdo->query('SELECT * FROM orders') as $row) {
            $oldOrders[$row['code']] = $row;
        }

        $orderUpsert = $pdo->prepare('INSERT INTO orders (code, number, counterparty_code, status, payment_status, paid_amount, delivery_method, warehouse_code, comment, total, source, is_site_order, created_at, updated_at, synced_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(code) DO UPDATE SET number = excluded.number, counterparty_code = excluded.counterparty_code, status = excluded.status,
                payment_status = excluded.payment_status, paid_amount = excluded.paid_amount, delivery_method = excluded.delivery_method,
                warehouse_code = excluded.warehouse_code, comment = excluded.comment, total = excluded.total, source = excluded.source,
                updated_at = excluded.updated_at, synced_at = excluded.synced_at');

        $itemsByOrder = [];
        foreach ($snapshot['order_items'] ?? [] as $it) {
            $itemsByOrder[$it['order_id']][] = $it;
        }
        $historyByOrder = [];
        foreach ($snapshot['order_history'] ?? [] as $h) {
            $historyByOrder[$h['order_id']][] = $h;
        }

        foreach ($snapshot['orders'] ?? [] as $o) {
            $code = (string) $o['id'];
            $old = $oldOrders[$code] ?? null;
            $isSite = ($o['source'] ?? 'onec') === 'site' ? 1 : 0;
            $newData = [
                'number' => (string) $o['number'], 'counterparty_code' => (string) $o['counterparty_code'],
                'status' => (string) $o['status'], 'payment_status' => (string) $o['payment_status'], 'paid_amount' => (int) $o['paid_amount'],
                'delivery_method' => (string) $o['delivery_method'], 'warehouse_code' => (string) $o['warehouse_code'],
                'comment' => (string) ($o['comment'] ?? ''), 'total' => (int) $o['total'], 'source' => (string) ($o['source'] ?? 'onec'),
                'created_at' => (string) $o['created_at'], 'updated_at' => (string) ($o['updated_at'] ?? ''),
            ];

            $needsItems = false;
            if ($old === null) {
                $orderUpsert->execute([$code, $newData['number'], $newData['counterparty_code'], $newData['status'], $newData['payment_status'], $newData['paid_amount'], $newData['delivery_method'], $newData['warehouse_code'], $newData['comment'], $newData['total'], $newData['source'], $isSite, $newData['created_at'], $newData['updated_at'], $now]);
                $stats['orders']++;
                $stats['changes']++;
                $needsItems = true;
                if (!$initial) {
                    $cpName = $cpNames[$newData['counterparty_code']] ?? $newData['counterparty_code'];
                    $itemsCount = count($itemsByOrder[$code] ?? []);
                    feed_add('order', 'Новый заказ ' . $newData['number'] . ' от ' . $cpName, $itemsCount . ' ' . plural($itemsCount, ['позиция', 'позиции', 'позиций']) . ' на ' . format_money($newData['total']), $code, null, $newData['counterparty_code'], $code, $revision, $now);
                }
            } else {
                $changed = false;
                foreach ($newData as $field => $value) {
                    if ((string) $old[$field] !== (string) $value) {
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    $orderUpsert->execute([$code, $newData['number'], $newData['counterparty_code'], $newData['status'], $newData['payment_status'], $newData['paid_amount'], $newData['delivery_method'], $newData['warehouse_code'], $newData['comment'], $newData['total'], $newData['source'], $isSite ? 1 : (int) $old['is_site_order'], $newData['created_at'], $newData['updated_at'], $now]);
                    $stats['orders']++;
                    $stats['changes']++;
                    $needsItems = $old['updated_at'] !== $newData['updated_at'];
                    if (!$initial) {
                        if ($old['status'] !== $newData['status']) {
                            $oldMeta = order_status_meta((string) $old['status']);
                            $newMeta = order_status_meta($newData['status']);
                            feed_add('order_status', 'Заказ ' . $newData['number'] . ' — ' . $newMeta['label'], 'Статус изменён в 1С: ' . $oldMeta['short'] . ' → ' . $newMeta['short'], $code, null, $newData['counterparty_code'], $code, $revision, $now);
                        }
                        if ($old['payment_status'] !== $newData['payment_status'] || (int) $old['paid_amount'] !== $newData['paid_amount']) {
                            $payMeta = payment_status_meta($newData['payment_status']);
                            feed_add('payment', 'Заказ ' . $newData['number'] . ' — ' . $payMeta['label'], 'Оплачено ' . format_money($newData['paid_amount']) . ' из ' . format_money($newData['total']), $code, null, $newData['counterparty_code'], $code, $revision, $now);
                        }
                    }
                }
            }

            if ($needsItems) {
                $pdo->prepare('DELETE FROM order_items WHERE order_code = ?')->execute([$code]);
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_code, product_code, article, name, unit, qty, price, sum) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($itemsByOrder[$code] ?? [] as $it) {
                    $itemStmt->execute([$code, $it['product_id'] ?? null, (string) ($it['article'] ?? ''), (string) $it['name'], (string) ($it['unit'] ?? 'шт'), (int) $it['qty'], (int) $it['price'], (int) $it['sum']]);
                }

                $pdo->prepare('DELETE FROM order_history WHERE order_code = ?')->execute([$code]);
                $histStmt = $pdo->prepare('INSERT INTO order_history (order_code, status, comment, created_at) VALUES (?, ?, ?, ?)');
                $history = $historyByOrder[$code] ?? [];
                usort($history, fn ($a, $b) => strcmp((string) $a['created_at'], (string) $b['created_at']));
                foreach ($history as $h) {
                    $histStmt->execute([$code, (string) $h['status'], (string) ($h['comment'] ?? ''), (string) $h['created_at']]);
                }
            }
        }

        /* ---- Оплаты --------------------------------------------------------- */
        $oldPayments = [];
        foreach ($pdo->query('SELECT code FROM payments') as $row) {
            $oldPayments[$row['code']] = true;
        }
        $payStmt = $pdo->prepare('INSERT INTO payments (code, counterparty_code, order_code, date, amount, purpose, document_no) VALUES (?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(code) DO UPDATE SET counterparty_code = excluded.counterparty_code, order_code = excluded.order_code, date = excluded.date,
                amount = excluded.amount, purpose = excluded.purpose, document_no = excluded.document_no');
        foreach ($snapshot['payments'] ?? [] as $pay) {
            $code = (string) $pay['id'];
            $isNew = !isset($oldPayments[$code]);
            $payStmt->execute([$code, (string) $pay['counterparty_code'], $pay['order_id'] !== null ? (string) $pay['order_id'] : null, (string) $pay['date'], (int) $pay['amount'], (string) ($pay['purpose'] ?? ''), (string) ($pay['document_no'] ?? '')]);
            if ($isNew) {
                $stats['payments']++;
                $stats['changes']++;
                if (!$initial) {
                    $cpName = $cpNames[$pay['counterparty_code']] ?? $pay['counterparty_code'];
                    feed_add('payment_in', 'Поступление оплаты ' . format_money((int) $pay['amount']), $cpName . ' · ' . ($pay['purpose'] ?? '') . (($pay['document_no'] ?? '') !== '' ? ' · ' . $pay['document_no'] : ''), $code, null, (string) $pay['counterparty_code'], $pay['order_id'] !== null ? (string) $pay['order_id'] : null, $revision, $now);
                }
            }
        }

        /* ---- Документы ------------------------------------------------------ */
        $oldDocuments = [];
        foreach ($pdo->query('SELECT code FROM documents') as $row) {
            $oldDocuments[$row['code']] = true;
        }
        $docStmt = $pdo->prepare('INSERT INTO documents (code, counterparty_code, order_code, type, number, date, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(code) DO UPDATE SET counterparty_code = excluded.counterparty_code, order_code = excluded.order_code, type = excluded.type,
                number = excluded.number, date = excluded.date, amount = excluded.amount, status = excluded.status');
        $orderNumbers = [];
        foreach ($snapshot['orders'] ?? [] as $o) {
            $orderNumbers[(string) $o['id']] = (string) $o['number'];
        }
        foreach ($snapshot['documents'] ?? [] as $doc) {
            $code = (string) $doc['id'];
            $isNew = !isset($oldDocuments[$code]);
            $docStmt->execute([$code, (string) $doc['counterparty_code'], $doc['order_id'] !== null ? (string) $doc['order_id'] : null, (string) $doc['type'], (string) $doc['number'], (string) $doc['date'], (int) $doc['amount'], (string) ($doc['status'] ?? '')]);
            if ($isNew) {
                $stats['documents']++;
                $stats['changes']++;
                if (!$initial) {
                    $orderNo = $doc['order_id'] !== null ? ($orderNumbers[(string) $doc['order_id']] ?? '') : '';
                    feed_add('document', document_type_label((string) $doc['type']) . ' ' . $doc['number'], ($orderNo !== '' ? 'К заказу ' . $orderNo . ' · ' : '') . format_money((int) $doc['amount']) . ' · ' . ($doc['status'] ?? ''), $code, null, (string) $doc['counterparty_code'], $doc['order_id'] !== null ? (string) $doc['order_id'] : null, $revision, $now);
                }
            }
        }

        /* ---- Чистка ленты --------------------------------------------------- */
        $pdo->exec('DELETE FROM feed_events WHERE id NOT IN (SELECT id FROM feed_events ORDER BY id DESC LIMIT 200)');

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $stats;
}

function feed_add(string $kind, string $title, string $detail = '', string $entityCode = '', ?string $priceType = null, ?string $counterpartyCode = null, ?string $orderCode = null, int $revision = 0, ?string $createdAt = null): void
{
    $stmt = db()->prepare('INSERT INTO feed_events (created_at, revision, kind, entity_code, price_type, counterparty_code, order_code, title, detail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$createdAt ?? now_str(), $revision, $kind, $entityCode, $priceType, $counterpartyCode, $orderCode, $title, $detail]);
}

/**
 * Оформление заказа из корзины дилера: цены пересчитываются в 1С, заказ
 * создаётся там и сразу подтягивается обратно на сайт.
 *
 * @param array<int, string> $items product_code => qty
 */
function site_place_order(array $user, array $items, string $delivery, string $warehouse, string $comment): array
{
    $pdo = db();
    $cpCode = (string) ($user['counterparty_code'] ?? '');
    if ($cpCode === '') {
        throw new RuntimeException('К аккаунту не привязан контрагент. Обратитесь к менеджеру.');
    }

    $cpStmt = $pdo->prepare('SELECT * FROM counterparties WHERE code = ?');
    $cpStmt->execute([$cpCode]);
    $cp = $cpStmt->fetch();
    if (!$cp) {
        throw new RuntimeException('Контрагент не найден. Дождитесь синхронизации с 1С или обратитесь к менеджеру.');
    }

    $qtyMap = [];
    foreach ($items as $productCode => $qty) {
        $qty = (int) $qty;
        if ($qty > 0) {
            $qtyMap[(string) $productCode] = min(9999, $qty);
        }
    }
    if (!$qtyMap) {
        throw new RuntimeException('Корзина пуста.');
    }

    $payloadItems = [];
    foreach ($qtyMap as $productCode => $qty) {
        $stmt = $pdo->prepare('SELECT code FROM products WHERE code = ? AND is_active = 1');
        $stmt->execute([$productCode]);
        if ($stmt->fetchColumn() === false) {
            throw new RuntimeException('Одна из позиций больше не продаётся. Обновите корзину.');
        }
        $payloadItems[] = ['product_code' => $productCode, 'qty' => $qty];
    }

    $delivery = in_array($delivery, ['pickup', 'delivery'], true) ? $delivery : 'pickup';
    $warehouse = $warehouse === 'north' ? 'north' : 'main';

    $onecOrder = onec_create_order([
        'counterparty_code' => $cpCode,
        'delivery_method' => $delivery,
        'warehouse_code' => $warehouse,
        'comment' => mb_substr(trim($comment), 0, 300),
        'items' => $payloadItems,
    ]);

    // Сразу забираем изменения из 1С, чтобы заказ и задолженность появились на сайте.
    sync_run('order', true);

    $find = $pdo->prepare('SELECT * FROM orders WHERE code = ? OR number = ? ORDER BY id DESC LIMIT 1');
    $find->execute([(string) $onecOrder['code'], (string) $onecOrder['number']]);
    $order = $find->fetch();
    if (!$order) {
        throw new RuntimeException('Заказ создан в 1С, но ещё не получен сайтом. Обновите страницу через пару секунд.');
    }

    // Очищаем корзину.
    $clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_code = ?');
    foreach (array_keys($qtyMap) as $productCode) {
        $clear->execute([(int) $user['id'], $productCode]);
    }

    return $order;
}
