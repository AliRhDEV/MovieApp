import { defineConfig, devices } from '@playwright/test';
import { resolve } from 'node:path';

export default defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    timeout: 30_000,

    reporter: [
        ['list'],
        ['html', { open: 'never' }],
    ],

    use: {
        baseURL: 'http://127.0.0.1:8010',
        trace: 'on-first-retry',
        video: 'on-first-retry',
    },

    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],

    webServer: {
        command:
            'php e2e/prepare.php && php artisan serve --env=e2e --host=127.0.0.1 --port=8010',
        url: 'http://127.0.0.1:8010/up',
        reuseExistingServer: false,
        timeout: 180_000,
        env: {
            APP_ENV: 'e2e',
            APP_CONFIG_CACHE: resolve('bootstrap/cache/config-e2e.php'),
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: resolve('database/e2e.sqlite'),
            DB_URL: '',
            SESSION_SECURE_COOKIE: 'false',
        },
    },
});