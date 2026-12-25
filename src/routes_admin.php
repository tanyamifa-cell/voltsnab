<?php
declare(strict_types=1);

function dispatch_admin(string $method, string $path): bool
{
    /* ---- Обзор (менеджер и администратор) --------------------------------- */
    if ($method === 'GET' && $path === '/admin') {
        $user = require_role(['admin', 'manager']);
        $orders = orders_for_user($user);
        $leads = leads_list();
        $newLeads = array_values(array_filter($leads, fn ($l) => $l['status'] === 'new'));
        $debtors = counterparties_list();
        usort($debtors, fn ($a, $b) => (int) $b['debt'] <=> (int) $a['debt']);

        render_app('admin/dashboard', [
            'pageTitle' => 'Обзор · Панель управления · ВольтСнаб',
            'user' => $user,
            'orders' => array_slice($orders, 0, 5),
            'ordersTotal' => count($orders),
            'leadsNew' => count($newLeads),
            'debtors' => array_slice(array_filter($debtors, fn ($c) => (int) $c['debt'] > 0), 0, 4),
            'feed' => feed_for_user($user, 8),
            'sync' => sync_info(),
            'stats' => site_stats(),
        ], 'dashboard');
        return true;
    }

    /* ---- Заказы ----------------------------------------------------------- */
    if ($method === 'GET' && $path === '/admin/orders') {
        $user = require_role(['admin', 'manager']);
        $filters = ['status' => get_str('status'), 'q' => get_str('q'), 'client' => get_str('client')];
        render_app('admin/orders', [
            'pageTitle' => 'Заказы · Панель управления · ВольтСнаб',
            'user' => $user,
            'orders' => orders_for_user($user, $filters),
            'filters' => $filters,
            'clients' => counterparties_list(),
            'sync' => sync_info(),
        ], 'orders');
        return true;
    }

    if ($method === 'GET' && preg_match('#^/admin/orders/(\d+)$#', $path, $m)) {
        $user = require_role(['admin', 'manager']);
        $order = order_full((int) $m[1]);
        if (!$order) {
            flash_set('error', 'Заказ не найден.');
            redirect('/admin/orders');
        }
        render_app('admin/order_show', [
            'pageTitle' => 'Заказ ' . $order['number'] . ' · ВольтСнаб',
            'user' => $user,
            'order' => $order,
            'sync' => sync_info(),
            'onecUrl' => onec_emulator_order_url((string) $order['code']),
        ], 'orders');
        return true;
    }

    /* ---- Клиенты ---------------------------------------------------------- */
    if ($method === 'GET' && $path === '/admin/clients') {
        $user = require_role(['admin', 'manager']);
        $pdo = db();
        $statsByCp = [];
        foreach ($pdo->query("SELECT counterparty_code, COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS total,
                SUM(CASE WHEN status NOT IN ('shipped', 'canceled') THEN 1 ELSE 0 END) AS active_cnt
                FROM orders GROUP BY counterparty_code") as $row) {
            $statsByCp[$row['counterparty_code']] = $row;
        }
        $usersByCp = [];
        foreach ($pdo->query("SELECT counterparty_code, COUNT(*) AS cnt FROM users WHERE role = 'dealer' AND counterparty_code IS NOT NULL GROUP BY counterparty_code") as $row) {
            $usersByCp[$row['counterparty_code']] = (int) $row['cnt'];
        }

        $clients = counterparties_list();
        foreach ($clients as &$client) {
            $client['orders_count'] = (int) ($statsByCp[$client['code']]['cnt'] ?? 0);
            $client['orders_total'] = (int) ($statsByCp[$client['code']]['total'] ?? 0);
            $client['active_orders'] = (int) ($statsByCp[$client['code']]['active_cnt'] ?? 0);
            $client['users_count'] = $usersByCp[$client['code']] ?? 0;
        }
        unset($client);

        render_app('admin/clients', [
            'pageTitle' => 'Клиенты · Панель управления · ВольтСнаб',
            'user' => $user,
            'clients' => $clients,
            'sync' => sync_info(),
        ], 'clients');
        return true;
    }

    /* ---- Заявки ----------------------------------------------------------- */
    if ($method === 'GET' && $path === '/admin/leads') {
        $user = require_role(['admin', 'manager']);
        render_app('admin/leads', [
            'pageTitle' => 'Заявки на подключение · ВольтСнаб',
            'user' => $user,
            'leads' => leads_list(),
            'sync' => sync_info(),
        ], 'leads');
        return true;
    }

    if ($method === 'POST' && preg_match('#^/admin/leads/(\d+)/status$#', $path, $m)) {
        require_csrf();
        require_role(['admin', 'manager']);
        $pdo = db();
        $stmt = $pdo->prepare('SELECT status FROM leads WHERE id = ?');
        $stmt->execute([(int) $m[1]]);
        $status = $stmt->fetchColumn();
        if ($status === false) {
            flash_set('error', 'Заявка не найдена.');
            redirect('/admin/leads');
        }
        if ($status === 'new') {
            $pdo->prepare("UPDATE leads SET status = 'processed', processed_at = ? WHERE id = ?")->execute([now_str(), (int) $m[1]]);
            flash_set('success', 'Заявка отмечена как обработанная.');
        } else {
            $pdo->prepare("UPDATE leads SET status = 'new', processed_at = NULL WHERE id = ?")->execute([(int) $m[1]]);
            flash_set('success', 'Заявка возвращена в новые.');
        }
        redirect('/admin/leads');
    }

    /* ---- Пользователи (только администратор) ------------------------------ */
    if ($method === 'GET' && $path === '/admin/users') {
        $user = require_role('admin');
        render_app('admin/users', [
            'pageTitle' => 'Пользователи · ВольтСнаб',
            'user' => $user,
            'users' => users_list(),
            'clients' => counterparties_list(),
            'sync' => sync_info(),
        ], 'users');
        return true;
    }

    if ($method === 'POST' && $path === '/admin/users/create') {
        require_csrf();
        $admin = require_role('admin');
        $pdo = db();

        $fullName = post_str('full_name');
        $email = post_str('email');
        $role = post_str('role', 'dealer');
        $cpCode = post_str('counterparty_code');

        if (mb_strlen($fullName) < 2) {
            flash_set('error', 'Укажите ФИО пользователя.');
            redirect('/admin/users');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Укажите корректный email.');
            redirect('/admin/users');
        }
        if (!in_array($role, ['dealer', 'manager', 'admin'], true)) {
            flash_set('error', 'Неизвестная роль.');
            redirect('/admin/users');
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? COLLATE NOCASE');
        $check->execute([$email]);
        if ($check->fetchColumn() !== false) {
            flash_set('error', 'Пользователь с таким email уже существует.');
            redirect('/admin/users');
        }

        if ($role === 'dealer') {
            if ($cpCode === '' || !counterparty_by_code($cpCode)) {
                flash_set('error', 'Для дилера выберите контрагента из 1С.');
                redirect('/admin/users');
            }
        } else {
            $cpCode = '';
        }

        $tempPassword = generate_temp_password();
        $stmt = $pdo->prepare('INSERT INTO users (email, full_name, role, password_hash, must_change_password, counterparty_code, is_blocked, created_at) VALUES (?, ?, ?, ?, 1, ?, 0, ?)');
        $stmt->execute([$email, $fullName, $role, password_hash($tempPassword, PASSWORD_DEFAULT), $cpCode !== '' ? $cpCode : null, now_str()]);

        flash_set('success', 'Пользователь «' . $fullName . '» создан. Временный пароль: ' . $tempPassword . ' — передайте его пользователю, при первом входе он должен будет сменить пароль.');
        redirect('/admin/users');
    }

    if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/reset$#', $path, $m)) {
        require_csrf();
        require_role('admin');
        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([(int) $m[1]]);
        $target = $stmt->fetch();
        if (!$target) {
            flash_set('error', 'Пользователь не найден.');
            redirect('/admin/users');
        }
        $tempPassword = generate_temp_password();
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?')->execute([password_hash($tempPassword, PASSWORD_DEFAULT), (int) $target['id']]);
        flash_set('success', 'Новый временный пароль для ' . $target['email'] . ': ' . $tempPassword . ' (потребуется смена при входе).');
        redirect('/admin/users');
    }

    if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/toggle$#', $path, $m)) {
        require_csrf();
        $admin = require_role('admin');
        if ((int) $admin['id'] === (int) $m[1]) {
            flash_set('error', 'Нельзя заблокировать собственную учётную запись.');
            redirect('/admin/users');
        }
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, is_blocked FROM users WHERE id = ?');
        $stmt->execute([(int) $m[1]]);
        $target = $stmt->fetch();
        if (!$target) {
            flash_set('error', 'Пользователь не найден.');
            redirect('/admin/users');
        }
        $newValue = (int) $target['is_blocked'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE users SET is_blocked = ? WHERE id = ?')->execute([$newValue, (int) $target['id']]);
        flash_set('success', $newValue === 1 ? 'Пользователь заблокирован.' : 'Пользователь разблокирован.');
        redirect('/admin/users');
    }

    if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/link$#', $path, $m)) {
        require_csrf();
        require_role('admin');
        $pdo = db();
        $cpCode = post_str('counterparty_code');
        if ($cpCode !== '' && !counterparty_by_code($cpCode)) {
            flash_set('error', 'Контрагент не найден в синхронизированных данных 1С.');
            redirect('/admin/users');
        }
        $stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ?');
        $stmt->execute([(int) $m[1]]);
        $target = $stmt->fetch();
        if (!$target) {
            flash_set('error', 'Пользователь не найден.');
            redirect('/admin/users');
        }
        if ($target['role'] !== 'dealer') {
            flash_set('error', 'Привязка контрагента доступна только для дилеров.');
            redirect('/admin/users');
        }
        $pdo->prepare('UPDATE users SET counterparty_code = ? WHERE id = ?')->execute([$cpCode !== '' ? $cpCode : null, (int) $target['id']]);
        flash_set('success', 'Привязка дилера к контрагенту обновлена.');
        redirect('/admin/users');
    }

    /* ---- Мониторинг обмена с 1С (только администратор) -------------------- */
    if ($method === 'GET' && $path === '/admin/sync') {
        $user = require_role('admin');
        render_app('admin/sync', [
            'pageTitle' => 'Обмен с 1С · ВольтСнаб',
            'user' => $user,
            'sync' => sync_info(),
            'logs' => sync_log_list(20),
            'journal' => onec_mode() === 'builtin' ? onec_journal_entries(12) : [],
            'config' => onec_config(),
        ], 'sync');
        return true;
    }

    if ($method === 'POST' && $path === '/admin/sync/run') {
        require_csrf();
        require_role('admin');
        $result = sync_run('manual', true);
        if (($result['ok'] ?? false) === false) {
            flash_set('error', 'Синхронизация не выполнена: ' . ($result['error'] ?? 'неизвестная ошибка'));
        } else {
            $state = sync_state();
            $summary = 'Синхронизация выполнена: версия данных ' . ($result['revision'] ?? 0) . ', ' . ($result['duration_ms'] ?? 0) . ' мс.';
            if (!empty($result['stats']['changes'])) {
                $summary .= ' Изменений: ' . (int) $result['stats']['changes'] . '.';
            } else {
                $summary .= ' Новых изменений в 1С нет.';
            }
            flash_set('success', $summary);
        }
        redirect('/admin/sync');
    }

    return false;
}
