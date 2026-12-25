<?php
declare(strict_types=1);

function dispatch_onec(string $method, string $path): bool
{
    /* ---- Главное ---------------------------------------------------------- */
    if ($method === 'GET' && ($path === '/1c' || $path === '/1c/')) {
        render_onec('dashboard', [
            'pageTitle' => 'Главное · 1С:Управление торговлей · ВольтСнаб',
            'stats' => onec_admin_stats(),
            'journal' => onec_journal_entries(6),
            'orders' => array_slice(onec_admin_orders(), 0, 5),
            'sync' => sync_info(),
        ], 'dashboard');
        return true;
    }

    /* ---- Номенклатура ----------------------------------------------------- */
    if ($method === 'GET' && $path === '/1c/products') {
        $q = get_str('q');
        render_onec('products', [
            'pageTitle' => 'Номенклатура · 1С:Управление торговлей',
            'products' => onec_admin_products($q),
            'q' => $q,
            'stats' => onec_admin_stats(),
            'sync' => sync_info(),
        ], 'products');
        return true;
    }

    if ($method === 'GET' && $path === '/1c/products/new') {
        render_onec('product_edit', [
            'pageTitle' => 'Новая номенклатура · 1С',
            'product' => null,
            'productId' => 0,
            'categories' => onec_db()->query('SELECT * FROM categories ORDER BY sort, id')->fetchAll(),
            'priceTypes' => seed_catalog_data()['price_types'],
            'warehouseList' => seed_catalog_data()['warehouses'],
            'old' => flash_get('old', []),
            'sync' => sync_info(),
        ], 'products');
        return true;
    }

    if ($method === 'GET' && preg_match('#^/1c/products/(\d+)$#', $path, $m)) {
        $product = onec_product_full((int) $m[1]);
        if (!$product) {
            flash_set('error', 'Позиция номенклатуры не найдена.');
            redirect('/1c/products');
        }
        render_onec('product_edit', [
            'pageTitle' => $product['article'] . ' · Номенклатура · 1С',
            'product' => $product,
            'productId' => (int) $product['id'],
            'categories' => onec_db()->query('SELECT * FROM categories ORDER BY sort, id')->fetchAll(),
            'priceTypes' => seed_catalog_data()['price_types'],
            'warehouseList' => seed_catalog_data()['warehouses'],
            'old' => flash_get('old', []),
            'sync' => sync_info(),
        ], 'products');
        return true;
    }

    if ($method === 'POST' && $path === '/1c/products/save') {
        require_csrf();
        $id = (int) post_str('id', '0');
        $data = [
            'article' => post_str('article'),
            'name' => post_str('name'),
            'brand' => post_str('brand'),
            'category_id' => (int) post_str('category_id', '1'),
            'unit' => post_str('unit', 'шт'),
            'short_desc' => post_str('short_desc'),
            'description' => post_str('description'),
            'lead_days' => (int) post_str('lead_days', '5'),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'prices' => [
                'opt' => (int) post_str('price_opt', '0'),
                'dealer' => (int) post_str('price_dealer', '0'),
                'partner' => (int) post_str('price_partner', '0'),
            ],
            'stocks' => [
                'main' => (int) post_str('stock_main', '0'),
                'north' => (int) post_str('stock_north', '0'),
            ],
        ];

        try {
            $savedId = onec_save_product($id > 0 ? $id : null, $data);
            flash_set('success', 'Позиция «' . $data['name'] . '» сохранена в 1С. Сайт подхватит изменения автоматически в течение нескольких секунд.');
            redirect('/1c/products/' . $savedId);
        } catch (Throwable $e) {
            flash_set('error', $e->getMessage());
            flash_set('old', $data);
            redirect($id > 0 ? '/1c/products/' . $id : '/1c/products/new');
        }
    }

    /* ---- Контрагенты ------------------------------------------------------ */
    if ($method === 'GET' && $path === '/1c/counterparties') {
        render_onec('counterparties', [
            'pageTitle' => 'Контрагенты · 1С:Управление торговлей',
            'counterparties' => onec_admin_counterparties(),
            'priceTypes' => seed_catalog_data()['price_types'],
            'sync' => sync_info(),
        ], 'counterparties');
        return true;
    }

    if ($method === 'GET' && preg_match('#^/1c/counterparties/(\d+)$#', $path, $m)) {
        $cp = onec_find_counterparty((int) $m[1]);
        if (!$cp) {
            flash_set('error', 'Контрагент не найден.');
            redirect('/1c/counterparties');
        }
        render_onec('counterparty_edit', [
            'pageTitle' => $cp['name'] . ' · Контрагент · 1С',
            'cp' => $cp,
            'priceTypes' => seed_catalog_data()['price_types'],
            'old' => flash_get('old', []),
            'sync' => sync_info(),
        ], 'counterparties');
        return true;
    }

    if ($method === 'POST' && $path === '/1c/counterparties/save') {
        require_csrf();
        $id = (int) post_str('id', '0');
        $data = [
            'name' => post_str('name'),
            'inn' => post_str('inn'),
            'kpp' => post_str('kpp'),
            'contact_name' => post_str('contact_name'),
            'phone' => post_str('phone'),
            'email' => post_str('email'),
            'price_type' => post_str('price_type', 'opt'),
            'credit_limit' => (int) post_str('credit_limit', '0'),
            'debt' => (int) post_str('debt', '0'),
            'manager' => post_str('manager'),
        ];
        try {
            onec_save_counterparty($id, $data);
            flash_set('success', 'Контрагент «' . $data['name'] . '» сохранён в 1С. Изменения условий и задолженности появятся на сайте автоматически.');
            redirect('/1c/counterparties/' . $id);
        } catch (Throwable $e) {
            flash_set('error', $e->getMessage());
            flash_set('old', $data);
            redirect('/1c/counterparties/' . $id);
        }
    }

    /* ---- Заказы клиентов -------------------------------------------------- */
    if ($method === 'GET' && $path === '/1c/orders') {
        $status = get_str('status');
        $q = get_str('q');
        render_onec('orders', [
            'pageTitle' => 'Заказы клиентов · 1С:Управление торговлей',
            'orders' => onec_admin_orders($status, $q),
            'status' => $status,
            'q' => $q,
            'sync' => sync_info(),
        ], 'orders');
        return true;
    }

    if ($method === 'GET' && preg_match('#^/1c/orders/(\d+)$#', $path, $m)) {
        $order = onec_order_full((int) $m[1]);
        if (!$order) {
            flash_set('error', 'Заказ не найден.');
            redirect('/1c/orders');
        }
        render_onec('order_edit', [
            'pageTitle' => 'Заказ ' . $order['number'] . ' · 1С',
            'order' => $order,
            'warehouses' => seed_catalog_data()['warehouses'],
            'sync' => sync_info(),
        ], 'orders');
        return true;
    }

    if ($method === 'POST' && preg_match('#^/1c/orders/(\d+)/status$#', $path, $m)) {
        require_csrf();
        $id = (int) $m[1];
        $status = post_str('status');
        try {
            $changed = onec_set_order_status($id, $status);
            flash_set('success', $changed
                ? 'Статус заказа изменён на «' . order_status_meta($status)['label'] . '». Сайт обновит заказ в кабинете дилера автоматически.'
                : 'Статус не изменился.');
        } catch (Throwable $e) {
            flash_set('error', $e->getMessage());
        }
        redirect('/1c/orders/' . $id);
    }

    if ($method === 'POST' && preg_match('#^/1c/orders/(\d+)/pay$#', $path, $m)) {
        require_csrf();
        $id = (int) $m[1];
        try {
            $paid = onec_mark_order_paid($id);
            flash_set('success', $paid
                ? 'Оплата проведена в 1С: задолженность контрагента уменьшена, чек оплаты появится в кабинете дилера.'
                : 'Заказ уже полностью оплачен.');
        } catch (Throwable $e) {
            flash_set('error', $e->getMessage());
        }
        redirect('/1c/orders/' . $id);
    }

    /* ---- Журнал изменений -------------------------------------------------- */
    if ($method === 'GET' && $path === '/1c/journal') {
        render_onec('journal', [
            'pageTitle' => 'Журнал изменений · 1С:Управление торговлей',
            'entries' => onec_journal_entries(80),
            'revision' => onec_revision(),
            'sync' => sync_info(),
        ], 'journal');
        return true;
    }

    /* ---- Эмуляция HTTP-сервиса обмена (JSON-снимок) ------------------------ */
    if ($method === 'GET' && $path === '/1c/api/snapshot') {
        json_response(onec_snapshot_builtin());
    }

    return false;
}
