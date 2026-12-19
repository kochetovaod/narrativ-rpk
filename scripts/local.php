<?php

// Установка в чистый клон. Никаких параметров подключения от пользователя.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

function stopLocal(string $message): never
{
    fwrite(STDERR, "STOP: $message\n");
    exit(1);
}

function runLocal(array $args): void
{
    $child = proc_open([PHP_BINARY, ...$args], [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($child) || proc_close($child) !== 0) {
        stopLocal('Ошибка на шаге '.implode(' ', $args));
    }
}

$root = dirname(__DIR__);
chdir($root);
$mode = $argv[1] ?? '';
if ($argc !== 2 || !in_array($mode, ['init', 'check'], true)) {
    stopLocal('php scripts/local.php init | check');
}
if (PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 4) {
    stopLocal('Нужен PHP 8.4');
}
foreach (['pdo_sqlite', 'sqlite3', 'mbstring', 'openssl', 'intl', 'gd', 'curl', 'zip', 'dom', 'xml', 'fileinfo', 'bcmath'] as $ext) {
    if (!extension_loaded($ext)) {
        stopLocal("Нет расширения $ext");
    }
}
foreach (array_keys(getenv()) as $key) {
    if (preg_match('/^(APP_|DB_|MAIL_|PLATFORM_|CACHE_|SESSION_|QUEUE_|BROADCAST_|FILESYSTEM_|REDIS_|LARAVEL_)/i', $key)) {
        stopLocal("Внешняя переменная $key. Проверьте окружение.");
    }
}
foreach (['vendor/autoload.php', 'public/build/manifest.json', 'artisan'] as $path) {
    if (!is_file($path)) {
        stopLocal("Нет $path");
    }
}
if (file_exists('public/hot') || glob('bootstrap/cache/config*.php') || is_link('.env') ||
    is_link('database') || is_link('database/database.sqlite') || realpath('database') !== $root.DIRECTORY_SEPARATOR.'database') {
    stopLocal('Проверьте пути, public/hot и кэш конфигурации');
}
$db = 'database/database.sqlite';
if ($mode === 'init') {
    if (file_exists('.env') || file_exists($db) || file_exists('public/storage') || is_link('public/storage')) {
        stopLocal('Нужна новая копия. Для существующей используйте check.');
    }
    runLocal(['scripts/prepare-local.php', '--sqlite']);
    $handle = @fopen($db, 'xb');
    if (!$handle) {
        stopLocal('Файл SQLite не создан');
    }
    fclose($handle);
}
if (!is_file('.env') || !is_file($db)) {
    stopLocal('Нет локальной конфигурации или SQLite');
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('local') || config('app.name') !== 'NarrativLocal' ||
    config('app.url') !== 'http://127.0.0.1:8000' || !config('app.key') ||
    config('database.default') !== 'sqlite' || config('database.connections.sqlite.url') ||
    config('database.connections.sqlite.database') !== database_path('database.sqlite') ||
    config('mail.default') !== 'array' || config('queue.default') !== 'sync' ||
    config('platform.prefix') !== '/admin' || config('platform.domain')) {
    stopLocal('Настройки не соответствуют изолированной установке');
}
$pdo = new PDO('sqlite:'.realpath($db));
if ($mode === 'init') {
    runLocal(['artisan', 'migrate', '--no-interaction']);
    $pages = [
        'about' => 'О компании', 'contacts' => 'Контакты', 'equipment' => 'Оборудование',
        'faq' => 'Вопросы и ответы', 'blog' => 'Блог', 'portfolio' => 'Портфолио',
        'services' => 'Услуги',
    ];
    $pdo->beginTransaction();
    $insert = $pdo->prepare('INSERT INTO pages (slug, title) VALUES (?, ?)');
    foreach ($pages as $slug => $title) {
        $insert->execute([$slug, $title]);
    }
    $pdo->commit();
    runLocal(['artisan', 'storage:link']);
}
if (realpath('storage/app/public') === false || realpath('public/storage') !== realpath('storage/app/public')) {
    stopLocal('Проверьте связь public/storage с storage/app/public');
}
if ((int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() < 7) {
    stopLocal('Не хватает начальных страниц');
}
echo "LOCAL_OK sqlite mail=array pages>=7\n";
