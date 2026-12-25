<?php
/**
 * Пример настройки источника данных 1С.
 * Скопируйте файл в storage/onec_config.php и включите нужный режим.
 *
 *   builtin — встроенный эмулятор 1С (storage/onec.sqlite), работает без платформы 1С;
 *   http    — настоящая 1С, опубликованная с HTTP-сервисом volt-exchange.
 */
return [
    'mode' => 'builtin', // 'builtin' | 'http'
    'url' => 'http://localhost:8081/volt/hs/volt-exchange',
    'login' => '',
    'password' => '',
];
