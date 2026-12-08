import { randomBytes } from 'node:crypto';
import { spawn, spawnSync } from 'node:child_process';
import { mkdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

const root = process.cwd();
const port = process.env.STADIUM_E2E_PORT ?? '8765';
const runId = process.env.STADIUM_E2E_RUN_ID;

if (!runId || !/^[\da-f-]{36}$/i.test(runId)) {
    throw new Error('Playwright did not provide a valid isolated run ID.');
}

const tempDir = path.join(tmpdir(), `stadium-browser-check-${runId}`);
const cacheRoot = path.join(root, 'storage', 'framework', 'testing');
const cacheDir = path.join(cacheRoot, `browser-check-${runId}`);
const viewPath = path.join(tempDir, 'views');
const cachePath = (name) => path.relative(root, path.join(cacheDir, name));
const cleanup = () => {
    rmSync(tempDir, { recursive: true, force: true });
    rmSync(cacheDir, { recursive: true, force: true });
};

try {
    mkdirSync(tempDir);
    mkdirSync(cacheRoot, { recursive: true });
    mkdirSync(cacheDir);
    mkdirSync(viewPath);
} catch (error) {
    cleanup();
    throw error;
}

const baseURL = `http://127.0.0.1:${port}`;
const env = {
    ...process.env,
    APP_ENV: 'testing',
    APP_DEBUG: 'true',
    APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
    APP_URL: baseURL,
    APP_CONFIG_CACHE: cachePath('config.php'),
    APP_EVENTS_CACHE: cachePath('events.php'),
    APP_PACKAGES_CACHE: cachePath('packages.php'),
    APP_ROUTES_CACHE: cachePath('routes.php'),
    APP_SERVICES_CACHE: cachePath('services.php'),
    BCRYPT_ROUNDS: '4',
    CACHE_STORE: 'array',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: path.join(tempDir, 'database.sqlite'),
    DB_URL: '',
    LOG_CHANNEL: 'stderr',
    MAIL_MAILER: 'array',
    QUEUE_CONNECTION: 'sync',
    SESSION_DRIVER: 'database',
    VIEW_COMPILED_PATH: viewPath,
};

const migration = spawnSync('php', ['artisan', 'migrate:fresh', '--seed', '--force'], {
    cwd: root,
    env,
    stdio: 'inherit',
});

if (migration.error || migration.status !== 0) {
    cleanup();

    if (migration.error) {
        throw migration.error;
    }

    process.exit(migration.status ?? 1);
}

const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`, '--no-reload'], {
    cwd: root,
    env,
    stdio: 'inherit',
});

let stopping = false;

const shutdown = (signal) => {
    if (stopping) {
        return;
    }

    stopping = true;

    if (server.exitCode === null) {
        server.kill(signal);
    } else {
        cleanup();
    }
};

process.on('SIGINT', () => shutdown('SIGINT'));
process.on('SIGTERM', () => shutdown('SIGTERM'));

server.on('error', (error) => {
    console.error(error);
    cleanup();
    process.exitCode = 1;
});

server.on('exit', (code, signal) => {
    cleanup();
    process.exitCode = stopping ? 0 : (code ?? (signal ? 1 : 0));
});
