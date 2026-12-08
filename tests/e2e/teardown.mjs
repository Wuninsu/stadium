import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

export default async function globalTeardown() {
    const runId = process.env.STADIUM_E2E_RUN_ID;

    if (!runId || !/^[\da-f-]{36}$/i.test(runId)) {
        throw new Error('Playwright did not provide a valid isolated run ID for cleanup.');
    }

    const root = process.cwd();
    const targets = [
        path.join(root, 'storage', 'framework', 'testing', `browser-check-${runId}`),
        path.join(tmpdir(), `stadium-browser-check-${runId}`),
    ];

    for (const target of targets) {
        rmSync(target, { recursive: true, force: true });
    }
}
