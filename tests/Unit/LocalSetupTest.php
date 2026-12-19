<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class LocalSetupTest extends TestCase
{
    public function test_sqlite_setup_is_exclusive_and_never_touches_existing_files(): void
    {
        $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'narrativ-'.bin2hex(random_bytes(8));
        mkdir($base.'/scripts', 0700, true);
        mkdir($base.'/database');
        mkdir($base.'/bootstrap/cache', 0700, true);
        $script = $base.'/scripts/prepare-local.php';
        $db = $base.'/database/database.sqlite';
        $env = $base.'/.env';
        $cache = $base.'/bootstrap/cache/config.php';
        copy(dirname(__DIR__, 2).'/scripts/prepare-local.php', $script);
        $run = fn () => (new Process([PHP_BINARY, $script, '--sqlite'], $base))->run();
        try {
            file_put_contents($cache, 'cache');
            $this->assertSame(1, $run());
            $this->assertFileDoesNotExist($env);
            unlink($cache);
            file_put_contents($db, 'existing');
            $this->assertSame(1, $run());
            $this->assertSame('existing', file_get_contents($db));
            $this->assertFileDoesNotExist($env);
            unlink($db);
            $this->assertSame(0, $run());
            $config = parse_ini_file($env, false, INI_SCANNER_RAW);
            $this->assertSame('sqlite', $config['DB_CONNECTION']);
            $this->assertArrayNotHasKey('DB_DATABASE', $config);
            $this->assertSame('local', $config['APP_ENV']);
            $this->assertSame('array', $config['MAIL_MAILER']);
            $hash = hash_file('sha256', $env);
            $this->assertSame(1, $run());
            $this->assertSame($hash, hash_file('sha256', $env));
        } finally {
            foreach ([$env, $db, $cache, $script] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            foreach (['/scripts', '/database', '/bootstrap/cache', '/bootstrap', ''] as $dir) {
                rmdir($base.$dir);
            }
        }
    }
}
