<?php
declare(strict_types=1);

function demo_accounts(): array
{
    $accounts = [];
    foreach (seed_catalog_data()['users'] as $user) {
        if ($user['email'] === 'dealer2@volt.test') {
            continue; // второй дилер доступен, но не перегружаем блок демо-доступа
        }
        $accounts[] = [
            'role' => $user['role'],
            'role_label' => role_label($user['role']),
            'name' => $user['full_name'],
            'email' => $user['email'],
            'password' => $user['password'],
            'note' => $user['note'],
        ];
    }
    return $accounts;
}

function dispatch_public(string $method, string $path): bool
{
    /* ---- Главная: о компании и каталоге ----------------------------------- */
    if ($method === 'GET' && $path === '/') {
        $user = current_user();
        $priceType = effective_price_type($user);
        $all = catalog_products([], $priceType);
        $filtersData = catalog_filters_data();
        $categories = $filtersData['categories'];

        $featured = [];
        foreach ($categories as $cat) {
            foreach ($all as $p) {
                if ($p['category_slug'] === $cat['slug']) {
                    $featured[] = $p;
                    break;
                }
            }
        }
        $featuredCodes = array_column($featured, 'code');
        foreach ($all as $p) {
            if (count($featured) >= 8) {
                break;
            }
            if (!in_array($p['code'], $featuredCodes, true) && $p['total_qty'] > 0) {
                $featured[] = $p;
                $featuredCodes[] = $p['code'];
            }
        }

        render_public('home', [
            'pageTitle' => 'ВольтСнаб — электротехника оптом со склада в Екатеринбурге',
            'metaDescription' => 'ВольтСнаб — оптовые поставки электротехники с 2011 года: кабель и провод, автоматика и щиты, освещение, розетки, электромонтажные изделия и кабельная арматура. Склады в Екатеринбурге, персональные цены для дилеров, документы для бухгалтерии.',
            'featured' => $featured,
            'categories' => $categories,
            'stats' => site_stats(),
            'warehousesCount' => count(warehouses_map()),
        ]);
        return true;
    }

    /* ---- Отдельная вкладка про обмен с 1С ---------------------------------- */
    if ($method === 'GET' && $path === '/integration') {
        $user = current_user();
        render_public('integration', [
            'pageTitle' => 'Обмен с 1С:УТ · Как сайт «ВольтСнаб» синхронизируется с 1С',
            'metaDescription' => 'Обмен сайта «ВольтСнаб» с 1С:УТ: номенклатура, цены по типам, остатки по складам, заказы, оплаты и документы обновляются автоматически за 2–3 секунды. Заказ с сайта создаётся в 1С документом «Заказ клиента».',
            'sync' => sync_info(),
            'stats' => site_stats(),
            'feed' => feed_for_user($user ?? ['role' => 'guest'], 12),
        ]);
        return true;
    }

    /* ---- Каталог ---------------------------------------------------------- */
    if ($method === 'GET' && $path === '/catalog') {
        $user = current_user();
        $priceType = effective_price_type($user);
        $filters = [
            'category' => get_str('category'),
            'q' => get_str('q'),
            'brand' => get_str('brand'),
            'stock' => get_str('stock') === '1' ? '1' : '',
            'sort' => get_str('sort'),
        ];
        $items = catalog_products($filters, $priceType);
        $filtersData = catalog_filters_data();

        $activeCategory = null;
        foreach ($filtersData['categories'] as $cat) {
            if ($cat['slug'] === $filters['category'] || $cat['code'] === $filters['category']) {
                $activeCategory = $cat;
                break;
            }
        }

        render_public('catalog', [
            'pageTitle' => ($activeCategory ? $activeCategory['name'] . ' оптом' : 'Каталог электротехники оптом') . ' · ВольтСнаб',
            'metaDescription' => 'Каталог электротехники оптом: кабель и провод, автоматика и щиты, освещение, розетки, электромонтаж и кабельная арматура. Цены и наличие на складах в Екатеринбурге.',
            'items' => $items,
            'filters' => $filters,
            'filtersData' => $filtersData,
            'activeCategory' => $activeCategory,
            'priceLabel' => effective_price_label($user),
            'sync' => sync_info(),
        ]);
        return true;
    }

    /* ---- Карточка товара -------------------------------------------------- */
    if ($method === 'GET' && preg_match('#^/product/([A-Za-z0-9_\-]+)$#', $path, $m)) {
        $user = current_user();
        $product = product_by_code($m[1]);
        if (!$product) {
            not_found_public();
        }
        $priceType = effective_price_type($user);
        $myPrice = (int) ($product['prices'][$priceType] ?? $product['prices']['opt'] ?? 0);
        $optPrice = (int) ($product['prices']['opt'] ?? 0);

        render_public('product', [
            'pageTitle' => $product['name'] . ' оптом · ВольтСнаб',
            'metaDescription' => $product['short_desc'] . ' Артикул ' . $product['article'] . '. Цена и наличие на складе в Екатеринбурге, оптовые поставки от «ВольтСнаб».',
            'product' => $product,
            'myPrice' => $myPrice,
            'optPrice' => $optPrice,
            'priceType' => $priceType,
            'priceLabel' => effective_price_label($user),
            'warehouses' => warehouses_map(),
            'related' => related_products($product, $priceType, 4),
            'sync' => sync_info(),
        ]);
        return true;
    }

    /* ---- Вход / выход ----------------------------------------------------- */
    if ($path === '/login') {
        if ($method === 'GET') {
            $user = current_user();
            if ($user) {
                redirect((int) $user['must_change_password'] === 1 ? '/change-password' : role_home((string) $user['role']));
            }
            render_public('login', [
                'pageTitle' => 'Вход в личный кабинет · ВольтСнаб',
                'metaDescription' => 'Вход в личный кабинет дилера и менеджера оптового портала «ВольтСнаб».',
                'demoAccounts' => demo_accounts(),
            ]);
            return true;
        }
        if ($method === 'POST') {
            require_csrf();
            $email = post_str('email');
            $password = (string) ($_POST['password'] ?? '');

            if ($email === '' || $password === '') {
                flash_set('error', 'Введите email и пароль.');
                flash_set('old', ['email' => $email]);
                redirect('/login');
            }

            $user = attempt_login($email, $password);
            if (!$user) {
                flash_set('error', 'Неверный email или пароль. Проверьте данные и попробуйте ещё раз.');
                flash_set('old', ['email' => $email]);
                redirect('/login');
            }

            login_user($user);
            if ((int) $user['must_change_password'] === 1) {
                flash_set('success', 'Вы вошли по временному паролю. Придумайте новый пароль, чтобы продолжить.');
                redirect('/change-password');
            }
            redirect(role_home((string) $user['role']));
        }
    }

    if ($path === '/logout' && $method === 'POST') {
        require_csrf();
        logout_user();
        session_start();
        flash_set('success', 'Вы вышли из личного кабинета.');
        redirect('/');
    }

    /* ---- Смена пароля (для любого вошедшего пользователя) ------------------ */
    if ($path === '/change-password') {
        $user = require_login();
        if ($method === 'GET') {
            render_app('auth/change_password', [
                'pageTitle' => 'Смена пароля · ВольтСнаб',
                'user' => $user,
                'returnTo' => local_path(get_str('return_to'), role_home((string) $user['role'])),
            ], '');
            return true;
        }
        if ($method === 'POST') {
            require_csrf();
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['new_password_confirm'] ?? '');
            $returnTo = local_path(post_str('return_to'), role_home((string) $user['role']));

            if (!password_verify($current, (string) $user['password_hash'])) {
                flash_set('error', 'Текущий пароль указан неверно.');
                redirect('/change-password?return_to=' . rawurlencode($returnTo));
            }
            $error = validate_new_password($new);
            if ($error !== null) {
                flash_set('error', $error);
                redirect('/change-password?return_to=' . rawurlencode($returnTo));
            }
            if ($new !== $confirm) {
                flash_set('error', 'Новый пароль и подтверждение не совпадают.');
                redirect('/change-password?return_to=' . rawurlencode($returnTo));
            }
            if ($current === $new) {
                flash_set('error', 'Новый пароль должен отличаться от текущего.');
                redirect('/change-password?return_to=' . rawurlencode($returnTo));
            }

            update_user_password((int) $user['id'], $new);
            flash_set('success', 'Пароль изменён. Используйте новый пароль при следующем входе.');
            redirect($returnTo);
        }
    }

    /* ---- Корзина: добавление --------------------------------------------- */
    if ($path === '/cart/add' && $method === 'POST') {
        require_csrf();
        $wantsJson = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || post_str('ajax') === '1';

        $user = require_login();
        $returnTo = local_path(post_str('return_to'), '/catalog');

        if ($user['role'] !== 'dealer') {
            if ($wantsJson) {
                json_response(['ok' => false, 'error' => 'Добавлять товары в корзину могут только дилеры.'], 403);
            }
            flash_set('error', 'Добавлять товары в корзину могут только дилеры.');
            redirect($returnTo);
        }

        $productCode = post_str('product_code');
        $qty = max(1, min(9999, (int) post_str('qty', '1')));
        $product = product_by_code($productCode);
        if (!$product) {
            if ($wantsJson) {
                json_response(['ok' => false, 'error' => 'Товар не найден или снят с продажи.'], 404);
            }
            flash_set('error', 'Товар не найден или снят с продажи.');
            redirect($returnTo);
        }

        $pdo = db();
        $stmt = $pdo->prepare('SELECT qty FROM cart_items WHERE user_id = ? AND product_code = ?');
        $stmt->execute([(int) $user['id'], $productCode]);
        $existing = $stmt->fetchColumn();
        $newQty = $existing === false ? $qty : min(9999, (int) $existing + $qty);

        $pdo->prepare('INSERT INTO cart_items (user_id, product_code, qty, added_at) VALUES (?, ?, ?, ?)
            ON CONFLICT(user_id, product_code) DO UPDATE SET qty = excluded.qty')
            ->execute([(int) $user['id'], $productCode, $newQty, now_str()]);

        if ($wantsJson) {
            $priceType = effective_price_type($user);
            $priceStmt = $pdo->prepare('SELECT price FROM prices WHERE product_code = ? AND price_type = ?');
            $priceStmt->execute([$productCode, $priceType]);
            $unitPrice = $priceStmt->fetchColumn();
            if ($unitPrice === false) {
                $priceStmt->execute([$productCode, 'opt']);
                $unitPrice = $priceStmt->fetchColumn();
            }
            $unitPrice = (int) ($unitPrice ?: 0);
            $cart = cart_full($user);

            $cartItems = [];
            foreach ($cart['items'] as $cartItem) {
                $cartItems[] = [
                    'code' => $cartItem['product_code'],
                    'name' => $cartItem['name'],
                    'article' => $cartItem['article'],
                    'brand' => $cartItem['brand'],
                    'unit' => $cartItem['unit'],
                    'qty' => (int) $cartItem['qty'],
                    'price' => (int) $cartItem['price'],
                    'sum' => (int) $cartItem['sum'],
                    'art' => product_art((string) $cartItem['category_slug']),
                ];
            }

            json_response([
                'ok' => true,
                'product' => [
                    'code' => $product['code'],
                    'name' => $product['name'],
                    'article' => $product['article'],
                    'brand' => $product['brand'],
                    'unit' => $product['unit'],
                    'price' => $unitPrice,
                    'art' => product_art((string) $product['category_slug']),
                ],
                'added_qty' => $qty,
                'line_qty' => $newQty,
                'line_sum' => $unitPrice * $newQty,
                'cart_items' => $cartItems,
                'cart_units' => (int) $cart['units'],
                'cart_positions' => (int) $cart['positions'],
                'cart_subtotal' => (int) $cart['subtotal'],
                'price_type_name' => price_type_name($priceType),
                'cart_url' => '/dealer/cart',
            ]);
        }

        flash_set('success', '«' . $product['name'] . '» — ' . $newQty . ' ' . $product['unit'] . ' в корзине.');
        redirect($returnTo);
    }

    /* ---- Заявка на партнёрство ------------------------------------------- */
    if ($path === '/become-partner') {
        if ($method === 'GET') {
            render_public('partner', [
                'pageTitle' => 'Стать партнёром · ВольтСнаб',
                'metaDescription' => 'Подключение дилеров и оптовых покупателей к порталу «ВольтСнаб»: персональные цены, остатки по складам, заказы и документы онлайн.',
                'old' => flash_get('old', []),
                'errors' => flash_get('errors', []),
            ]);
            return true;
        }
        if ($method === 'POST') {
            require_csrf();
            $fields = [
                'company' => post_str('company'),
                'contact_name' => post_str('contact_name'),
                'phone' => post_str('phone'),
                'email' => post_str('email'),
                'comment' => post_str('comment'),
            ];
            $errors = [];
            if (mb_strlen($fields['company']) < 2) {
                $errors['company'] = 'Укажите название компании.';
            }
            if (mb_strlen($fields['contact_name']) < 2) {
                $errors['contact_name'] = 'Укажите контактное лицо.';
            }
            if (mb_strlen(preg_replace('/\D+/', '', $fields['phone'])) < 10) {
                $errors['phone'] = 'Укажите телефон не менее чем из 10 цифр.';
            }
            if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Укажите корректный email.';
            }
            if (mb_strlen($fields['comment']) > 1000) {
                $errors['comment'] = 'Комментарий слишком длинный (до 1000 символов).';
            }

            if ($errors) {
                flash_set('errors', $errors);
                flash_set('old', $fields);
                flash_set('error', 'Проверьте заполнение формы.');
                redirect('/become-partner#form');
            }

            $stmt = db()->prepare('INSERT INTO leads (company, contact_name, phone, email, comment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$fields['company'], $fields['contact_name'], $fields['phone'], $fields['email'], $fields['comment'], 'new', now_str()]);

            flash_set('success', 'Заявка отправлена. Менеджер свяжется с вами в течение рабочего дня и откроет доступ в личный кабинет.');
            redirect('/become-partner');
        }
    }

    return false;
}
