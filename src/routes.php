<?php
declare(strict_types=1);

require_once __DIR__ . '/routes_public.php';
require_once __DIR__ . '/routes_dealer.php';
require_once __DIR__ . '/routes_admin.php';
require_once __DIR__ . '/routes_onec.php';

function dispatch(string $method, string $path): void
{
    $method = strtoupper($method);
    $path = '/' . trim($path, '/');

    // Эмулятор 1С живёт отдельно: свои страницы, свой интерфейс, без синхронизации.
    if ($path === '/1c' || str_starts_with($path, '/1c/')) {
        dispatch_onec($method, $path);
        return;
    }

    // API опроса синхронизации (вызывается JS каждые 3 секунды).
    if ($method === 'GET' && $path === '/api/sync') {
        handle_api_sync();
        return;
    }

    // Перед отдачей страницы проверяем, нет ли новых данных в 1С.
    try {
        sync_maybe();
    } catch (Throwable $e) {
        // Ошибка обмена не должна ронять сайт: её покажет индикатор в шапке.
    }

    if (dispatch_public($method, $path)) {
        return;
    }
    if (dispatch_dealer($method, $path)) {
        return;
    }
    if (dispatch_admin($method, $path)) {
        return;
    }

    http_response_code(404);
    render_public('404', [
        'pageTitle' => 'Страница не найдена · ВольтСнаб',
        'metaDescription' => 'Запрошенная страница не найдена.',
    ]);
}

function handle_api_sync(): void
{
    // Каждый опрос проверяет версию 1С: если она не изменилась — это дешёвое чтение,
    // если изменилась — изменения применяются сразу.
    $result = sync_run('poll');
    $state = sync_state();
    $revision = (int) ($state['revision'] ?? 0);
    $clientRevision = get_str('v');

    json_response([
        'ok' => (bool) ($result['ok'] ?? true),
        'online' => (bool) ($result['ok'] ?? true),
        'mode' => onec_mode(),
        'revision' => $revision,
        'changed' => $clientRevision !== '' && $clientRevision !== (string) $revision,
        'last_sync_at' => $state['last_sync_at'] ?? null,
        'last_sync_time' => format_time($state['last_sync_at'] ?? null),
        'last_error' => $state['last_error'] ?? '',
        'stats' => site_stats(),
    ]);
}

function not_found_public(): never
{
    http_response_code(404);
    render_public('404', [
        'pageTitle' => 'Страница не найдена · ВольтСнаб',
        'metaDescription' => 'Запрошенная страница не найдена.',
    ]);
    exit;
}
