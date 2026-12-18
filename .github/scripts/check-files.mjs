import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

const root = fileURLToPath(new URL('../../', import.meta.url));
const legacy = new Set(['database.md', 'database_seeders.md', '_database_migrations.md', '_resources_views_components_sections.md']);
const blocked = /(^|\/)(\.env($|\.)|auth\.json$|(?:id_rsa|id_ed25519)$|backups?\/)|\.(sql(?:\..*)?|zip|7z|rar|bak|dump|tgz|tar(?:\.gz)?|sqlite3?|pem|key|pfx|p12|phar)$|^(?:public\/(?:hot$|storage\/|build\/)|node_modules\/|vendor\/)/i;

export function checkFiles(files) {
    for (const name of files) {
        const path = name.toLowerCase();
        if (path === '.env.example') continue;
        if (legacy.has(path) || blocked.test(name) ||
            (/^(?:storage|bootstrap\/cache)\//i.test(name) && !name.endsWith('/.gitignore'))) {
            throw new Error('В Git попал локальный или служебный файл: ' + name);
        }
    }
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
    try {
        const files = execFileSync('git', ['ls-files', '-z'], { cwd: root, encoding: 'utf8' }).split('\0').filter(Boolean);
        checkFiles(files);
        console.log('CHECK_FILES_OK');
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
