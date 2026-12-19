<?php

// Только для новой локальной копии. Не загружает Laravel и не подключается к MySQL.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
$sqlite = $argc === 2 && $argv[1] === '--sqlite';
if ((!$sqlite && $argc !== 1) || is_file($root.'/bootstrap/cache/config.php')) {
    fwrite(STDERR, "Запустите без параметров или с --sqlite в новой копии без кэша конфигурации.\n");
    exit(1);
}

$settings = [
    'APP_NAME' => 'NarrativLocal',
    'APP_ENV' => 'local',
    'APP_DEBUG' => 'false',
    'APP_URL' => 'http://127.0.0.1:8000',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_LOCALE' => 'ru',
    'PLATFORM_PREFIX' => '/admin',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'narrativlocal',
    'DB_USERNAME' => 'narrativlocal',
    'DB_PASSWORD' => '""',
    'FILESYSTEM_DISK' => 'local',
    'SESSION_DRIVER' => 'file',
    'CACHE_STORE' => 'file',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
    'BROADCAST_CONNECTION' => 'log',
];

if ($sqlite) {
    $settings['DB_CONNECTION'] = 'sqlite';
    // Laravel выберет database/database.sqlite внутри этой копии.
    unset($settings['DB_HOST'], $settings['DB_PORT'], $settings['DB_DATABASE'],
        $settings['DB_USERNAME'], $settings['DB_PASSWORD']);
    if (file_exists($root.'/database/database.sqlite') || is_link($root.'/database/database.sqlite')) {
        fwrite(STDERR, "SQLite уже существует. Подготовка отменена.\n");
        exit(1);
    }
}

$lines = '';
foreach ($settings as $key => $value) {
    $lines .= "$key=$value\n";
}

umask(0077);
$file = @fopen($root.'/.env', 'xb');
if (! $file) {
    fwrite(STDERR, "Файл .env уже существует или нет доступа к папке. Ничего не изменено.\n");
    exit(1);
}
if (fwrite($file, $lines) !== strlen($lines) || ! fclose($file)) {
    fwrite(STDERR, "Не удалось полностью записать .env. Проверьте свободное место и файл.\n");
    exit(1);
}
if ($sqlite) {
    echo "LOCAL_ENV_OK\n";
    return;
}
echo "Локальный .env создан. В Блокноте заполните DB_PASSWORD паролем пользователя narrativlocal.\n";
