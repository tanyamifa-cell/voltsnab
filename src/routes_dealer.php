<?php
declare(strict_types=1);

function dispatch_dealer(string $method, string $path): bool
{
    /* ---- Обзор дилера ----------------------------------------------------- */
    if ($method === 'GET' && $path === '/dealer') {
        $user = require_role('dealer');
        $cpCode = (string) $user['counterparty_code'];
        $finance = dealer_finance($cpCode);
        $orders = orders_for_user($user);
        $activeOrders = array_values(array_filter($orders, fn ($o) => !in_array($o['status'], ['shipped', 'canceled'], true)));

        render_app('dealer/dashboard', [
            'pageTitle' => 'Обзор · Кабинет дилера · ВольтСнаб',
            'user' => $user,
            'finance' => $finance,
            'orders' => array_slice($orders, 0, 4),
            'activeOrders' => array_slice($activeOrders, 0, 4),
            'activeOrdersCount' => count($activeOrders),
            'ordersTotal' => count($orders),
            'feed' => feed_for_user($user, 8),
            'cartCount' => cart_count($user),
            'sync' => sync_info(),
            'priceType' => effective_price_type($user),
            'priceLabel' => effective_price_label($user),
        ], 'dashboard');
        return true;
    }

    /* ---- Корзина ---------------------------------------------------------- */
    if ($method === 'GET' && $path === '/dealer/cart') {
        $user = require_role('dealer');
        render_app('dealer/cart', [
            'pageTitle' => 'Корзина · ВольтСнаб',
            'user' => $user,
            'cart' => cart_full($user),
            'warehouses' => warehouses_map(),
            'old' => flash_get('old', []),
            'sync' => sync_info(),
            'cp' => counterparty_by_code((string) $user['counterparty_code']),
        ], 'cart');
        return true;
    }

    if ($method === 'POST' && $path === '/dealer/cart/update') {
        require_csrf();
        $user = require_role('dealer');
        $pdo = db();
        $qtyInput = $_POST['qty'] ?? [];
        if (is_array($qtyInput)) {
            $own = $pdo->prepare('SELECT qty FROM cart_items WHERE user_id = ? AND product_code = ?');
            foreach ($qtyInput as $code => $qty) {
                $code = (string) $code;
                $own->execute([(int) $user['id'], $code]);
                if ($own->fetchColumn() === false) {
                    continue;
                }
                $qty = (int) $qty;
                if ($qty <= 0) {
                    $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_code = ?')->execute([(int) $user['id'], $code]);
                } else {
                    $pdo->prepare('UPDATE cart_items SET qty = ? WHERE user_id = ? AND product_code = ?')->execute([min(9999, $qty), (int) $user['id'], $code]);
                }
            }
        }
        flash_set('success', 'Корзина обновлена.');
        redirect('/dealer/cart');
    }

    if ($method === 'POST' && $path === '/dealer/cart/remove') {
        require_csrf();
        $user = require_role('dealer');
        $code = post_str('product_code');
        db()->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_code = ?')->execute([(int) $user['id'], $code]);
        flash_set('success', 'Позиция удалена из корзины.');
        redirect('/dealer/cart');
    }

    if ($method === 'POST' && $path === '/dealer/cart/clear') {
        require_csrf();
        $user = require_role('dealer');
        db()->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([(int) $user['id']]);
        flash_set('success', 'Корзина очищена.');
        redirect('/dealer/cart');
    }

    if ($method === 'POST' && $path === '/dealer/cart/checkout') {
        require_csrf();
        $user = require_role('dealer');
        $pdo = db();

        // Сначала применяем количества, введённые на странице корзины.
        $qtyInput = $_POST['qty'] ?? [];
        if (is_array($qtyInput)) {
            $own = $pdo->prepare('SELECT qty FROM cart_items WHERE user_id = ? AND product_code = ?');
            foreach ($qtyInput as $code => $qty) {
                $code = (string) $code;
                $own->execute([(int) $user['id'], $code]);
                if ($own->fetchColumn() === false) {
                    continue;
                }
                $qty = (int) $qty;
                if ($qty <= 0) {
                    $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_code = ?')->execute([(int) $user['id'], $code]);
                } else {
                    $pdo->prepare('UPDATE cart_items SET qty = ? WHERE user_id = ? AND product_code = ?')->execute([min(9999, $qty), (int) $user['id'], $code]);
                }
            }
        }

        $delivery = post_str('delivery_method', 'pickup');
        $warehouse = post_str('warehouse_code', 'main');
        $comment = post_str('comment');
        $cart = cart_full($user);

        if (!$cart['items']) {
            flash_set('error', 'Корзина пуста — добавьте товары перед оформлением.');
            redirect('/dealer/cart');
        }

        $items = [];
        foreach ($cart['items'] as $item) {
            $items[$item['product_code']] = (int) $item['qty'];
        }

        try {
            $order = site_place_order($user, $items, $delivery, $warehouse, $comment);
            flash_set('success', 'Заказ ' . $order['number'] . ' создан в 1С и уже доступен в личном кабинете.');
            redirect('/dealer/orders/' . (int) $order['id']);
        } catch (Throwable $e) {
            flash_set('error', 'Не удалось оформить заказ: ' . $e->getMessage());
            flash_set('old', ['delivery_method' => $delivery, 'warehouse_code' => $warehouse, 'comment' => $comment]);
            redirect('/dealer/cart');
        }
    }

    /* ---- Заказы дилера ---------------------------------------------------- */
    if ($method === 'GET' && $path === '/dealer/orders') {
        $user = require_role('dealer');
        $filters = ['status' => get_str('status'), 'q' => get_str('q')];
        render_app('dealer/orders', [
            'pageTitle' => 'Мои заказы · ВольтСнаб',
            'user' => $user,
            'orders' => orders_for_user($user, $filters),
            'filters' => $filters,
            'sync' => sync_info(),
        ], 'orders');
        return true;
    }

    if ($method === 'GET' && preg_match('#^/dealer/orders/(\d+)$#', $path, $m)) {
        $user = require_role('dealer');
        $order = order_full((int) $m[1]);
        if (!$order || !order_belongs_to_user($order, $user)) {
            flash_set('error', 'Заказ не найден.');
            redirect('/dealer/orders');
        }
        render_app('dealer/order_show', [
            'pageTitle' => 'Заказ ' . $order['number'] . ' · ВольтСнаб',
            'user' => $user,
            'order' => $order,
            'sync' => sync_info(),
            'onecUrl' => onec_emulator_order_url((string) $order['code']),
        ], 'orders');
        return true;
    }

    if ($method === 'GET' && preg_match('#^/dealer/orders/(\d+)/invoice$#', $path, $m)) {
        $user = require_role('dealer');
        $order = order_full((int) $m[1]);
        if (!$order || !order_belongs_to_user($order, $user)) {
            flash_set('error', 'Заказ не найден.');
            redirect('/dealer/orders');
        }
        render_page('invoice', ['order' => $order]);
        return true;
    }

    /* ---- Финансы и документы --------------------------------------------- */
    if ($method === 'GET' && $path === '/dealer/finance') {
        $user = require_role('dealer');
        $finance = dealer_finance((string) $user['counterparty_code']);
        render_app('dealer/finance', [
            'pageTitle' => 'Финансы и документы · ВольтСнаб',
            'user' => $user,
            'finance' => $finance,
            'sync' => sync_info(),
        ], 'finance');
        return true;
    }

    /* ---- Профиль ---------------------------------------------------------- */
    if ($method === 'GET' && $path === '/dealer/profile') {
        $user = require_role('dealer');
        $cp = counterparty_by_code((string) $user['counterparty_code']);
        render_app('dealer/profile', [
            'pageTitle' => 'Профиль · ВольтСнаб',
            'user' => $user,
            'cp' => $cp,
            'sync' => sync_info(),
        ], 'profile');
        return true;
    }

    /* ---- Прайс-лист CSV с индивидуальными ценами -------------------------- */
    if ($method === 'GET' && $path === '/dealer/price-list.csv') {
        $user = require_role('dealer');
        $priceType = effective_price_type($user);
        $items = catalog_products([], $priceType);
        $warehouses = warehouses_map();

        $filename = 'volt-snab-price-' . price_type_name($priceType) . '-' . date('Ymd') . '.csv';
        $filename = preg_replace('/[^A-Za-z0-9._\-]+/', '-', str_replace(' ', '-', $filename)) ?: 'price.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        $header = ['Артикул', 'Наименование', 'Бренд', 'Категория', 'Ед. изм.', 'Цена, руб. (' . price_type_name($priceType) . ')'];
        foreach ($warehouses as $whName) {
            $header[] = 'Остаток: ' . $whName;
        }
        $header[] = 'Итого остаток';
        $header[] = 'Статус';
        $header[] = 'Цена базовая оптовая, руб.';
        fputcsv($out, $header, ';');

        foreach ($items as $item) {
            $row = [$item['article'], $item['name'], $item['brand'], $item['category_name'], $item['unit'], $item['my_price']];
            foreach (array_keys($warehouses) as $whCode) {
                $row[] = (int) ($item['stocks'][$whCode] ?? 0);
            }
            $row[] = $item['total_qty'];
            $row[] = stock_meta((int) $item['total_qty'], (int) $item['lead_days'])['label'];
            $row[] = $item['opt_price'];
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    return false;
}
