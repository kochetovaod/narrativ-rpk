<?php

// Только для новой локальной копии. Не загружает Laravel и не подключается к MySQL.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
if ($argc !== 1 || is_file($root.'/bootstrap/cache/config.php')) {
    fwrite(STDERR, "Запустите без параметров в новой копии без кэша конфигурации.\n");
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
echo "Локальный .env создан. В Блокноте заполните DB_PASSWORD паролем пользователя narrativlocal.\n";
