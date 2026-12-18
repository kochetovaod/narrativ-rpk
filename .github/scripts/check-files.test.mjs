import test from 'node:test';
import assert from 'node:assert/strict';
import { checkFiles } from './check-files.mjs';

test('Обычные исходники, lock-файлы, документация и безопасные заглушки разрешены', () => {
    checkFiles(['.env.example', 'composer.lock', 'package-lock.json', 'app/Models/Lead.php',
        'docs/DATABASE.md', 'public/vendor/orchid/app.js', 'storage/app/.gitignore', 'bootstrap/cache/.gitignore']);
});

test('Запрещены пароли, ключи, дампы, архивы и прежние выгрузки', () => {
    for (const path of ['.env', '.env.local', 'tmp/data.sql.gz', 'copy.ZIP', 'id_ed25519',
        'key.pem', 'private.p12', 'auth.json', 'composer.phar', 'database.md', 'database_seeders.md',
        '_database_migrations.md', '_resources_views_components_sections.md']) {
        assert.throws(() => checkFiles([path]), /служебный файл/);
    }
});

test('Запрещены данные, собранные ресурсы и runtime-кэш', () => {
    for (const path of ['storage/app/public/a.jpg', 'storage/app/private/a.png', 'public/storage/a.png',
        'public/build/manifest.json', 'public/hot', 'bootstrap/cache/config.php', 'node_modules/a.js', 'vendor/autoload.php']) {
        assert.throws(() => checkFiles([path]), /служебный файл/);
    }
});
