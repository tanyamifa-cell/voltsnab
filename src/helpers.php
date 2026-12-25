<?php
declare(strict_types=1);

/* ---- Базовые хелперы ----------------------------------------------------- */

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}

if (!function_exists('flash_set')) {
    function flash_set(string $key, mixed $value): void
    {
        $_SESSION['flash'][$key] = $value;
    }
}

if (!function_exists('flash_get')) {
    function flash_get(string $key, mixed $default = null): mixed
    {
        if (!array_key_exists($key, $_SESSION['flash'] ?? [])) {
            return $default;
        }
        $value = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $value;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['_csrf'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify(): bool
    {
        $token = $_POST['_csrf'] ?? '';
        return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
    }
}

if (!function_exists('require_csrf')) {
    function require_csrf(): void
    {
        if (!csrf_verify()) {
            http_response_code(419);
            exit('Сессия устарела. Вернитесь на предыдущую страницу и попробуйте ещё раз.');
        }
    }
}

if (!function_exists('local_path')) {
    /** Возвращает только локальный путь (защита от open redirect). */
    function local_path(?string $path, string $fallback = '/'): string
    {
        $path = (string) $path;
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return $fallback;
        }
        return $path;
    }
}

if (!function_exists('post_str')) {
    function post_str(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }
}

if (!function_exists('get_str')) {
    function get_str(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }
}

/* ---- Роли и пользователи ------------------------------------------------- */

if (!function_exists('role_label')) {
    function role_label(string $role): string
    {
        return match ($role) {
            'admin' => 'Администратор',
            'manager' => 'Менеджер',
            'dealer' => 'Дилер',
            default => 'Пользователь',
        };
    }
}

if (!function_exists('role_home')) {
    function role_home(string $role): string
    {
        return match ($role) {
            'admin', 'manager' => '/admin',
            'dealer' => '/dealer',
            default => '/login',
        };
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $result = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $result .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $result !== '' ? $result : '?';
    }
}

if (!function_exists('avatar_class')) {
    function avatar_class(int $id): string
    {
        $classes = ['avatar--yellow', 'avatar--mint', 'avatar--blue', 'avatar--coral'];
        return $classes[$id % count($classes)];
    }
}

if (!function_exists('generate_temp_password')) {
    function generate_temp_password(): string
    {
        return 'Volt-' . strtoupper(bin2hex(random_bytes(2))) . '-' . random_int(100, 999);
    }
}

/* ---- Даты, числа, статусы ------------------------------------------------ */

if (!function_exists('now_str')) {
    function now_str(int $offsetSeconds = 0): string
    {
        return date('Y-m-d H:i:s', time() + $offsetSeconds);
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $datetime, string $format = 'd.m.Y'): string
    {
        if (!$datetime) {
            return '—';
        }
        $ts = strtotime($datetime);
        return $ts ? date($format, $ts) : '—';
    }
}

if (!function_exists('months_ru')) {
    function months_ru(): array
    {
        return [
            1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
            5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
            9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
        ];
    }
}

if (!function_exists('format_date_ru')) {
    function format_date_ru(?string $datetime, bool $withTime = false): string
    {
        if (!$datetime) {
            return '—';
        }
        $ts = strtotime($datetime);
        if (!$ts) {
            return '—';
        }
        $months = months_ru();
        $result = date('j', $ts) . ' ' . $months[(int) date('n', $ts)];
        if ((int) date('Y', $ts) !== (int) date('Y')) {
            $result .= ' ' . date('Y', $ts);
        }
        if ($withTime) {
            $result .= ', ' . date('H:i', $ts);
        }
        return $result;
    }
}

if (!function_exists('format_time')) {
    function format_time(?string $datetime): string
    {
        return $datetime ? date('H:i:s', strtotime($datetime)) : '—';
    }
}

if (!function_exists('time_ago_ru')) {
    function time_ago_ru(?string $datetime): string
    {
        if (!$datetime) {
            return '—';
        }
        $ts = strtotime($datetime);
        if (!$ts) {
            return '—';
        }
        $diff = time() - $ts;
        if ($diff < 45) {
            return 'только что';
        }
        if ($diff < 3600) {
            return max(1, (int) round($diff / 60)) . ' мин назад';
        }
        if ($diff < 86400) {
            return (int) round($diff / 3600) . ' ч назад';
        }
        return format_date_ru($datetime, true);
    }
}

if (!function_exists('format_money')) {
    function format_money(int|float|string $amount): string
    {
        return number_format((float) $amount, 0, ',', ' ') . ' ₽';
    }
}

if (!function_exists('plural')) {
    function plural(int $number, array $forms): string
    {
        $n = abs($number) % 100;
        $n1 = $n % 10;
        if ($n > 10 && $n < 20) {
            return $forms[2];
        }
        if ($n1 > 1 && $n1 < 5) {
            return $forms[1];
        }
        if ($n1 === 1) {
            return $forms[0];
        }
        return $forms[2];
    }
}

if (!function_exists('order_status_meta')) {
    function order_status_meta(string $status): array
    {
        return match ($status) {
            'new' => ['label' => 'Принят в 1С', 'short' => 'Принят', 'class' => 'badge--blue', 'step' => 1],
            'processing' => ['label' => 'Комплектация', 'short' => 'Комплектация', 'class' => 'badge--yellow', 'step' => 2],
            'ready' => ['label' => 'Готов к отгрузке', 'short' => 'Готов', 'class' => 'badge--violet', 'step' => 3],
            'shipped' => ['label' => 'Отгружен', 'short' => 'Отгружен', 'class' => 'badge--green', 'step' => 4],
            'canceled' => ['label' => 'Отменён', 'short' => 'Отменён', 'class' => 'badge--red', 'step' => 0],
            default => ['label' => 'Неизвестно', 'short' => '—', 'class' => 'badge--gray', 'step' => 0],
        };
    }
}

if (!function_exists('order_statuses')) {
    function order_statuses(): array
    {
        return ['new' => 'Принят в 1С', 'processing' => 'Комплектация', 'ready' => 'Готов к отгрузке', 'shipped' => 'Отгружен', 'canceled' => 'Отменён'];
    }
}

if (!function_exists('payment_status_meta')) {
    function payment_status_meta(string $status): array
    {
        return match ($status) {
            'paid' => ['label' => 'Оплачен', 'class' => 'badge--green'],
            'partial' => ['label' => 'Частично оплачен', 'class' => 'badge--yellow'],
            'unpaid' => ['label' => 'Не оплачен', 'class' => 'badge--gray'],
            default => ['label' => '—', 'class' => 'badge--gray'],
        };
    }
}

if (!function_exists('stock_meta')) {
    function stock_meta(int $totalQty, int $leadDays = 5): array
    {
        if ($totalQty <= 0) {
            return ['key' => 'order', 'label' => 'Под заказ', 'hint' => 'поставка ' . $leadDays . ' ' . plural($leadDays, ['день', 'дня', 'дней']), 'class' => 'stock--order', 'dot' => 'gray'];
        }
        if ($totalQty < 10) {
            return ['key' => 'low', 'label' => 'Мало на складе', 'hint' => 'осталось ' . $totalQty . ' ' . plural($totalQty, ['единица', 'единицы', 'единиц']), 'class' => 'stock--low', 'dot' => 'orange'];
        }
        return ['key' => 'in', 'label' => 'В наличии', 'hint' => $totalQty . ' ' . plural($totalQty, ['единица', 'единицы', 'единиц']), 'class' => 'stock--in', 'dot' => 'green'];
    }
}

if (!function_exists('delivery_label')) {
    function delivery_label(string $code): string
    {
        return match ($code) {
            'pickup' => 'Самовывоз со склада',
            'delivery' => 'Доставка до объекта',
            default => $code,
        };
    }
}

if (!function_exists('document_type_label')) {
    function document_type_label(string $type): string
    {
        return match ($type) {
            'invoice' => 'Счёт на оплату',
            'updf' => 'УПД',
            'waybill' => 'Товарная накладная',
            default => $type,
        };
    }
}

if (!function_exists('document_type_short')) {
    function document_type_short(string $type): string
    {
        return match ($type) {
            'invoice' => 'Счёт',
            'updf' => 'УПД',
            'waybill' => 'Накладная',
            default => $type,
        };
    }
}

if (!function_exists('lead_status_meta')) {
    function lead_status_meta(string $status): array
    {
        return $status === 'processed'
            ? ['label' => 'Обработана', 'class' => 'badge--green']
            : ['label' => 'Новая', 'class' => 'badge--blue'];
    }
}

/* ---- SVG-иконки ---------------------------------------------------------- */

if (!function_exists('icon')) {
    function icon(string $name, string $class = 'icon'): string
    {
        $paths = [
            'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'box' => '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5v-9Z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
            'cart' => '<path d="M3 4h2.2l2.3 11.2a1.5 1.5 0 0 0 1.5 1.2h8.7a1.5 1.5 0 0 0 1.5-1.2L20.5 8H6.2"/><circle cx="9.5" cy="20" r="1.3"/><circle cx="17.5" cy="20" r="1.3"/>',
            'orders' => '<path d="M7 3h10v4H7z"/><path d="M7 5H5v16h14V5h-2"/><path d="M8.5 11h7M8.5 15h7M8.5 19h4"/>',
            'wallet' => '<rect x="3" y="6" width="18" height="14" rx="2.5"/><path d="M3 10h18M16 15h2.5"/><path d="M6 6V4.5h10"/>',
            'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 20.5c.6-3.7 3.2-5.6 7.5-5.6s6.9 1.9 7.5 5.6"/>',
            'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c.4-3.4 2.6-5.2 6-5.2s5.6 1.8 6 5.2"/><path d="M16 5.6a3.2 3.2 0 0 1 0 6.2M17.5 15.2c2 .7 3.2 2.3 3.5 4.8"/>',
            'truck' => '<path d="M3 6h11v10H3zM14 9h4l3 3.5V16h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/>',
            'sync' => '<path d="M20 7v4.5h-4.5M4 17v-4.5h4.5"/><path d="M18.6 9.2A7.2 7.2 0 0 0 6 7.2L4 10M5.4 14.8A7.2 7.2 0 0 0 18 16.8l2-2.8"/>',
            'logout' => '<path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/>',
            'lock' => '<rect x="5" y="10" width="14" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'minus' => '<path d="M5 12h14"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
            'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'arrow_left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'check' => '<path d="M5 12.5l4.4 4.4L19 6.8"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
            'alert' => '<path d="M12 3.5 21.5 20h-19L12 3.5Z"/><path d="M12 9.5v5M12 17.5v.5"/>',
            'chart' => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-5M12 16V7M16 16v-8"/>',
            'building' => '<path d="M4 21V5l8-2v18M12 8h8v13M2.5 21h19"/><path d="M7 8h2M7 12h2M7 16h2M15 12h2M15 16h2"/>',
            'download' => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 20h14"/>',
            'printer' => '<path d="M7 8V4h10v4M7 17H4V9h16v8h-3"/><rect x="7" y="14" width="10" height="6.5" rx="1"/>',
            'edit' => '<path d="M4 20h4l11-11-4-4L4 16v4Z"/><path d="M13.5 6.5l4 4"/>',
            'bolt' => '<path d="M13 2.5 5 13.5h5.5L10 21.5l9-12h-5.8L13 2.5Z"/>',
            'shield' => '<path d="M12 3l8 3v6c0 4.6-3.2 7.8-8 9-4.8-1.2-8-4.4-8-9V6l8-3Z"/><path d="M9 12l2.2 2.2L15.5 10"/>',
            'phone' => '<path d="M5 4h4l1.5 4.5-2.2 1.6a12 12 0 0 0 5.6 5.6l1.6-2.2L20 15v4a1.5 1.5 0 0 1-1.7 1.5C10.7 19.7 4.3 13.3 3.5 5.7A1.5 1.5 0 0 1 5 4Z"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
            'file' => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
            'doc' => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 13h3M9 17h6"/>',
            'spark' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3ZM19 16l.7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7L19 16Z"/>',
            'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5H5V6h5"/>',
            'trash' => '<path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"/>',
            'tag' => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="8" cy="8" r="1.4"/>',
            'warehouse' => '<path d="M3 21V9l9-5 9 5v12M3 21h18M8 21v-7h8v7M8 10h8"/>',
            'database' => '<ellipse cx="12" cy="5.5" rx="8" ry="3"/><path d="M4 5.5v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6M4 11.5v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
            'bolt_circle' => '<circle cx="12" cy="12" r="9"/><path d="M13 6.5 8.5 13H12l-1 4.5L15.5 11H12l1-4.5Z"/>',
            'list' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.5M4 12h.5M4 18h.5"/>',
        ];

        $body = $paths[$name] ?? $paths['spark'];

        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }
}

/* ---- Иллюстрации категорий ----------------------------------------------- */

if (!function_exists('product_art')) {
    /**
     * Технические SVG-иллюстрации по слагу категории. Не фото, а узнаваемая
     * графика: катушка кабеля, модульные автоматы, панель света и т. д.
     */
    function product_art(string $slug, string $class = 'product-art'): string
    {
        $open = '<svg class="' . e($class) . '" viewBox="0 0 240 160" fill="none" aria-hidden="true" focusable="false">';
        $close = '</svg>';

        $art = match ($slug) {
            'kabel' => '
                <circle cx="96" cy="84" r="56" stroke="currentColor" stroke-opacity=".14" stroke-width="16"/>
                <circle cx="96" cy="84" r="56" stroke="currentColor" stroke-width="3"/>
                <circle cx="96" cy="84" r="40" stroke="currentColor" stroke-width="10" stroke-opacity=".78"/>
                <circle cx="96" cy="84" r="24" stroke="currentColor" stroke-width="3"/>
                <circle cx="96" cy="84" r="7" fill="currentColor"/>
                <path d="M148 96c18 12 30 2 42 16s26 10 36 2" stroke="currentColor" stroke-width="8" stroke-linecap="round"/>
                <path d="M148 96c18 12 30 2 42 16" stroke="#F2C200" stroke-width="8" stroke-linecap="round"/>
                <circle cx="196" cy="48" r="20" stroke="currentColor" stroke-width="3" fill="#F7F7F3"/>
                <circle cx="189" cy="45" r="4.5" fill="#F2C200"/><circle cx="201" cy="45" r="4.5" fill="#F2C200"/><circle cx="195" cy="55" r="4.5" fill="#F2C200"/>
                <path d="M178 64l-6 10M204 68l8 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>',
            'avtomatika' => '
                <rect x="20" y="96" width="200" height="14" rx="3" fill="currentColor" fill-opacity=".18"/>
                <rect x="20" y="94" width="200" height="4" rx="2" fill="currentColor" fill-opacity=".55"/>
                <rect x="36" y="34" width="40" height="66" rx="5" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <rect x="46" y="46" width="20" height="24" rx="3" fill="#F2C200"/>
                <path d="M56 52v12M44 84h24" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                <rect x="86" y="26" width="44" height="74" rx="5" fill="currentColor" stroke="currentColor" stroke-width="3"/>
                <rect x="97" y="40" width="22" height="26" rx="3" fill="#F7F7F3"/>
                <path d="M108 46v14" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                <path d="M95 84h26" stroke="#F2C200" stroke-width="4" stroke-linecap="round"/>
                <rect x="140" y="34" width="40" height="66" rx="5" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <rect x="150" y="46" width="20" height="24" rx="3" fill="currentColor" fill-opacity=".2"/>
                <path d="M160 52v12M148 84h24" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                <path d="M36 22h144" stroke="currentColor" stroke-width="2.5" stroke-dasharray="3 7" stroke-linecap="round"/>',
            'osveschenie' => '
                <rect x="52" y="26" width="136" height="78" rx="8" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <rect x="66" y="40" width="108" height="50" rx="4" stroke="currentColor" stroke-width="2" stroke-opacity=".35"/>
                <path d="M84 40v50M104 40v50M124 40v50M144 40v50M164 40v50" stroke="currentColor" stroke-width="1.5" stroke-opacity=".22"/>
                <path d="M84 118l-12 22M120 118v24M156 118l12 22M100 118l-4 20M140 118l4 20" stroke="#F2C200" stroke-width="4" stroke-linecap="round"/>
                <path d="M100 36l4-8M120 36v-10M140 36l-4-8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-opacity=".5"/>',
            'rozetki' => '
                <rect x="58" y="28" width="124" height="104" rx="14" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <rect x="72" y="42" width="96" height="76" rx="9" stroke="currentColor" stroke-width="2" stroke-opacity=".28"/>
                <circle cx="120" cy="80" r="32" stroke="currentColor" stroke-width="3"/>
                <circle cx="108" cy="76" r="5" fill="currentColor"/><circle cx="132" cy="76" r="5" fill="currentColor"/>
                <path d="M120 92v8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                <path d="M108 64h24" stroke="#F2C200" stroke-width="4" stroke-linecap="round"/>
                <path d="M196 58h18M196 102h18M196 80h12" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-opacity=".35"/>',
            'montazh' => '
                <path d="M20 104c30 0 30-44 62-44s32 44 64 44 32-44 64-44" stroke="currentColor" stroke-width="22" stroke-linecap="round" stroke-opacity=".16"/>
                <path d="M20 104c30 0 30-44 62-44s32 44 64 44 32-44 64-44" stroke="currentColor" stroke-width="3"/>
                <path d="M44 96l6-24M62 82l10-22M86 62l18-4M110 72l16 6M136 88l18 2M160 74l16-10M184 62l16-2" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                <rect x="152" y="112" width="64" height="22" rx="4" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <circle cx="166" cy="123" r="3.5" fill="#F2C200"/><circle cx="180" cy="123" r="3.5" fill="currentColor"/><circle cx="194" cy="123" r="3.5" fill="currentColor"/>
                <rect x="24" y="30" width="56" height="18" rx="4" fill="#F2C200"/>
                <path d="M34 39h36" stroke="#10161C" stroke-width="3" stroke-linecap="round"/>',
            'armatura' => '
                <path d="M26 80h74c16 0 16-26 32-26h22" stroke="currentColor" stroke-width="18" stroke-linecap="round" stroke-opacity=".16"/>
                <path d="M26 80h74c16 0 16-26 32-26h22" stroke="currentColor" stroke-width="3"/>
                <rect x="26" y="62" width="34" height="36" rx="6" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <circle cx="43" cy="80" r="7" fill="#F2C200"/>
                <rect x="92" y="42" width="42" height="26" rx="13" fill="#F7F7F3" stroke="currentColor" stroke-width="3"/>
                <rect x="152" y="56" width="28" height="44" rx="5" fill="#F2C200"/>
                <rect x="184" y="64" width="28" height="36" rx="5" stroke="currentColor" stroke-width="3"/>
                <path d="M56 122h134M56 130h96M56 138h118" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-opacity=".28"/>',
            default => '<rect x="52" y="36" width="136" height="88" rx="12" stroke="currentColor" stroke-width="3"/><path d="M120 60l-16 24h20l-8 22 24-30h-20l8-16Z" fill="#F2C200"/>',
        };

        return $open . $art . $close;
    }
}

if (!function_exists('process_step_art')) {
    /**
     * Простые SVG-иллюстрации для блока «Как мы работаем».
     * Анимации задаются CSS-классами ps-* в app.css.
     */
    function process_step_art(string $key): string
    {
        $open = '<svg class="ps-art" viewBox="0 0 240 130" fill="none" aria-hidden="true" focusable="false">';
        $art = match ($key) {
            'request' => <<<'SVG'
  <g class="ps-float">
    <path d="M20 46 66 26 54 68 43 55 20 46Z" fill="#fff" stroke="#10161C" stroke-width="2.5" stroke-linejoin="round"/>
    <path d="M54 68 66 26" stroke="#10161C" stroke-width="2" stroke-linecap="round"/>
    <path d="M34 54l10 1" stroke="#10161C" stroke-width="2" stroke-linecap="round"/>
  </g>
  <rect x="78" y="20" width="118" height="92" rx="12" fill="#fff" stroke="#10161C" stroke-width="2.5"/>
  <path d="M78 34a12 12 0 0 1 12-12h94a12 12 0 0 1 12 12v12H78V34Z" fill="#F2C200" stroke="#10161C" stroke-width="2.5" stroke-linejoin="round"/>
  <circle cx="94" cy="34" r="3.2" fill="#10161C"/><circle cx="106" cy="34" r="3.2" fill="#10161C"/>
  <path d="M96 64h82M96 78h52M96 92h30" stroke="#10161C" stroke-width="3" stroke-linecap="round" opacity=".3"/>
  <rect x="152" y="72" width="30" height="27" rx="7" fill="#10161C"/>
  <path class="ps-draw" d="M160 85l4.5 4.5 8-9" stroke="#F2C200" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
  <g class="ps-cursor">
    <path d="M197 84l21 8-8.5 3.3-3.4 8.6L197 84Z" fill="#10161C" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
  </g>
  <circle class="ps-ping" cx="52" cy="94" r="5" fill="#F2C200" stroke="#10161C" stroke-width="2"/>
SVG,
            'select' => <<<'SVG'
  <g class="ps-swing">
    <path d="M70 28h58l28 32-36 36-50-50V28Z" fill="#fff" stroke="#10161C" stroke-width="2.5" stroke-linejoin="round"/>
    <circle cx="92" cy="44" r="5" fill="#F2C200" stroke="#10161C" stroke-width="2"/>
    <text x="119" y="74" font-family="Arial, sans-serif" font-size="24" font-weight="800" fill="#10161C">₽</text>
  </g>
  <rect x="146" y="42" width="62" height="66" rx="10" fill="#10161C"/>
  <rect x="156" y="52" width="42" height="15" rx="3" fill="#F2C200"/>
  <g fill="#fff">
    <rect x="156" y="75" width="10" height="9" rx="2"/><rect x="172" y="75" width="10" height="9" rx="2"/><rect x="188" y="75" width="10" height="9" rx="2" class="ps-blink"/>
    <rect x="156" y="89" width="10" height="9" rx="2"/><rect x="172" y="89" width="10" height="9" rx="2"/><rect x="188" y="89" width="10" height="9" rx="2" fill="#F2C200"/>
  </g>
  <g class="ps-float">
    <circle cx="38" cy="66" r="14" fill="#F2C200" stroke="#10161C" stroke-width="2.5"/>
    <text x="31" y="72" font-family="Arial, sans-serif" font-size="15" font-weight="800" fill="#10161C">₽</text>
  </g>
  <path d="M26 102c16 6 30 4 42-4" stroke="#10161C" stroke-width="2" stroke-dasharray="4 6" stroke-linecap="round" opacity=".4"/>
SVG,
            'ship' => <<<'SVG'
  <g class="ps-float">
    <rect x="20" y="58" width="42" height="36" rx="5" fill="#fff" stroke="#10161C" stroke-width="2.5"/>
    <path d="M20 69h42M41 58v36" stroke="#10161C" stroke-width="2"/>
    <rect x="27" y="40" width="28" height="22" rx="4" fill="#F2C200" stroke="#10161C" stroke-width="2.5"/>
    <path d="M34 40v8M48 40v8" stroke="#10161C" stroke-width="2" stroke-linecap="round"/>
  </g>
  <g class="ps-truck">
    <rect x="86" y="42" width="78" height="44" rx="7" fill="#10161C"/>
    <path d="M164 56h24l15 17v13h-39V56Z" fill="#F2C200" stroke="#10161C" stroke-width="2.5" stroke-linejoin="round"/>
    <rect x="171" y="62" width="17" height="11" rx="2" fill="#fff"/>
    <path d="M95 53h52M95 62h36" stroke="#fff" stroke-width="2.5" stroke-linecap="round" opacity=".32"/>
    <g class="ps-wheel"><circle cx="112" cy="93" r="12" fill="#fff" stroke="#10161C" stroke-width="3"/><path d="M100 93h24M112 81v24" stroke="#10161C" stroke-width="2"/><circle cx="112" cy="93" r="3" fill="#10161C"/></g>
    <g class="ps-wheel"><circle cx="186" cy="93" r="12" fill="#fff" stroke="#10161C" stroke-width="3"/><path d="M174 93h24M186 81v24" stroke="#10161C" stroke-width="2"/><circle cx="186" cy="93" r="3" fill="#10161C"/></g>
  </g>
  <path class="ps-road" d="M14 112h212" stroke="#10161C" stroke-width="2.5" stroke-dasharray="12 11" stroke-linecap="round" opacity=".4"/>
  <path d="M66 76h-8M72 64h-10" stroke="#10161C" stroke-width="2.5" stroke-linecap="round" opacity=".35"/>
SVG,
            'docs' => <<<'SVG'
  <g class="ps-float">
    <circle cx="42" cy="48" r="16" fill="#10161C"/>
    <path d="M36 48l4.5 4.5 8-9" stroke="#F2C200" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M33 62l-4 15 13-6 13 6-4-15" fill="#F2C200" stroke="#10161C" stroke-width="2" stroke-linejoin="round"/>
  </g>
  <g class="ps-doc">
    <path d="M74 16h64l26 26v78H74V16Z" fill="#fff" stroke="#10161C" stroke-width="2.5" stroke-linejoin="round"/>
    <path d="M138 16v26h26" fill="#F3F1EB" stroke="#10161C" stroke-width="2.5" stroke-linejoin="round"/>
    <path d="M88 58h64M88 71h50M88 84h36" stroke="#10161C" stroke-width="3" stroke-linecap="round" opacity=".3"/>
    <path class="ps-draw" d="M96 98l9 9 20-22" stroke="#1E8A5B" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
  </g>
  <g class="ps-stamp">
    <rect x="160" y="64" width="52" height="38" rx="8" fill="#F2C200" stroke="#10161C" stroke-width="2.5"/>
    <path d="M170 76h32M170 88h24" stroke="#10161C" stroke-width="3" stroke-linecap="round"/>
  </g>
SVG,
            default => '',
        };
        return $open . $art . '</svg>';
    }
}

/* ---- Навигация ----------------------------------------------------------- */

if (!function_exists('nav_for_role')) {
    function nav_for_role(string $role): array
    {
        if ($role === 'dealer') {
            return [
                ['key' => 'dashboard', 'label' => 'Обзор', 'href' => '/dealer', 'icon' => 'dashboard'],
                ['key' => 'catalog', 'label' => 'Каталог', 'href' => '/catalog', 'icon' => 'box'],
                ['key' => 'cart', 'label' => 'Корзина', 'href' => '/dealer/cart', 'icon' => 'cart'],
                ['key' => 'orders', 'label' => 'Мои заказы', 'href' => '/dealer/orders', 'icon' => 'orders'],
                ['key' => 'finance', 'label' => 'Финансы и документы', 'href' => '/dealer/finance', 'icon' => 'wallet'],
                ['key' => 'profile', 'label' => 'Профиль', 'href' => '/dealer/profile', 'icon' => 'user'],
            ];
        }

        $nav = [
            ['key' => 'dashboard', 'label' => 'Обзор', 'href' => '/admin', 'icon' => 'dashboard'],
            ['key' => 'orders', 'label' => 'Заказы', 'href' => '/admin/orders', 'icon' => 'orders'],
            ['key' => 'clients', 'label' => 'Клиенты', 'href' => '/admin/clients', 'icon' => 'building'],
            ['key' => 'leads', 'label' => 'Заявки', 'href' => '/admin/leads', 'icon' => 'mail'],
        ];

        if ($role === 'admin') {
            $nav[] = ['key' => 'users', 'label' => 'Пользователи', 'href' => '/admin/users', 'icon' => 'users'];
            $nav[] = ['key' => 'sync', 'label' => 'Обмен с 1С', 'href' => '/admin/sync', 'icon' => 'sync'];
        }

        return $nav;
    }
}

if (!function_exists('nav_for_onec')) {
    function nav_for_onec(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'Главное', 'href' => '/1c/', 'icon' => 'dashboard'],
            ['key' => 'products', 'label' => 'Номенклатура', 'href' => '/1c/products', 'icon' => 'box'],
            ['key' => 'counterparties', 'label' => 'Контрагенты', 'href' => '/1c/counterparties', 'icon' => 'building'],
            ['key' => 'orders', 'label' => 'Заказы клиентов', 'href' => '/1c/orders', 'icon' => 'orders'],
            ['key' => 'journal', 'label' => 'Журнал изменений', 'href' => '/1c/journal', 'icon' => 'list'],
        ];
    }
}

/* ---- Рендер шаблонов ----------------------------------------------------- */

if (!function_exists('render_public')) {
    function render_public(string $template, array $data = []): void
    {
        $data['user'] = current_user();
        extract($data, EXTR_SKIP);
        ob_start();
        require TEMPLATES_DIR . '/public/' . $template . '.php';
        $content = ob_get_clean();
        require TEMPLATES_DIR . '/public_layout.php';
    }
}

if (!function_exists('render_app')) {
    function render_app(string $template, array $data = [], string $activeNav = ''): void
    {
        $user = $data['user'] ?? current_user();
        if (!$user) {
            redirect('/login');
        }

        $data['user'] = $user;
        $data['activeNav'] = $activeNav;
        $pageTitle = $data['pageTitle'] ?? ('Личный кабинет · ВольтСнаб');
        $bodyClass = 'app-body';
        extract($data, EXTR_SKIP);

        ob_start();
        require TEMPLATES_DIR . '/app/' . $template . '.php';
        $viewContent = ob_get_clean();
        require TEMPLATES_DIR . '/app_layout.php';
    }
}

if (!function_exists('render_onec')) {
    function render_onec(string $template, array $data = [], string $activeNav = ''): void
    {
        $data['activeNav'] = $activeNav;
        $pageTitle = $data['pageTitle'] ?? ('1С:Управление торговлей · ВольтСнаб');
        extract($data, EXTR_SKIP);
        ob_start();
        require TEMPLATES_DIR . '/onec/' . $template . '.php';
        $viewContent = ob_get_clean();
        require TEMPLATES_DIR . '/onec_layout.php';
    }
}

if (!function_exists('render_page')) {
    /** Страница без общего лейаута (печатная форма счёта). */
    function render_page(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require TEMPLATES_DIR . '/' . $template . '.php';
    }
}

if (!function_exists('json_response')) {
    function json_response(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
