import { defineConfig } from '@playwright/test';
import { randomUUID } from 'node:crypto';

const port = process.env.STADIUM_E2E_PORT ?? '8765';
const baseURL = `http://127.0.0.1:${port}`;
const runId = randomUUID();
process.env.STADIUM_E2E_RUN_ID = runId;

export default defineConfig({
    testDir: './tests/e2e',
    testMatch: '**/*.spec.js',
    globalTeardown: './tests/e2e/teardown.mjs',
    fullyParallel: false,
    workers: 1,
    reporter: 'list',
    outputDir: 'test-results/e2e',
    timeout: 60_000,
    expect: {
        timeout: 10_000,
    },
    use: {
        baseURL,
        browserName: 'chromium',
        headless: true,
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
        viewport: { width: 1440, height: 1000 },
    },
    webServer: {
        command: 'node tests/e2e/start-server.mjs',
        url: `${baseURL}/login`,
        timeout: 120_000,
        reuseExistingServer: false,
        env: {
            STADIUM_E2E_RUN_ID: runId,
            STADIUM_E2E_PORT: port,
        },
    },
});
