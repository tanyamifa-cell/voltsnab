<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Yekaterinburg');
mb_internal_encoding('UTF-8');

define('ROOT_DIR', dirname(__DIR__));
define('STORAGE_DIR', ROOT_DIR . '/storage');
define('DB_PATH', STORAGE_DIR . '/volt.sqlite');
define('ONEC_DB_PATH', STORAGE_DIR . '/onec.sqlite');
define('SYNC_LOCK_PATH', STORAGE_DIR . '/sync.lock');
define('TEMPLATES_DIR', ROOT_DIR . '/templates');

require_once __DIR__ . '/seed_data.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/onec_api.php';
require_once __DIR__ . '/sync.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/routes.php';
