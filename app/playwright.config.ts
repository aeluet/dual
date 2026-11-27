import { defineConfig, devices } from '@playwright/test';

/**
 * E2E + accessibility suite (ADR-0014, spec §10.2, §12.3 #5). Run: `npm run e2e`
 * (needs `npm run build` and PHP). The web server seeds a throw-away SQLite database
 * (e2e/start-server.sh). The "setup" project logs in each role once and saves its session.
 */
const PORT = Number(process.env.E2E_PORT ?? 8123);
// E2E_CHANNEL=chrome uses the installed Google Chrome instead of the bundled Chromium.
const channel = process.env.E2E_CHANNEL ? { channel: process.env.E2E_CHANNEL } : {};

export default defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    timeout: 60_000,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL: `http://127.0.0.1:${PORT}`,
        locale: 'eu-ES',
        actionTimeout: 15_000,
        navigationTimeout: 30_000,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'setup', testMatch: /auth\.setup\.ts/, use: { ...channel } },
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'], ...channel },
            dependencies: ['setup'],
            testIgnore: /auth\.setup\.ts/,
        },
    ],
    webServer: {
        command: 'sh e2e/start-server.sh',
        url: `http://127.0.0.1:${PORT}/login`,
        reuseExistingServer: false,
        timeout: 120_000,
        env: { E2E_PORT: String(PORT) },
    },
});
