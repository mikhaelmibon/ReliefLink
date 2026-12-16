import { defineConfig, devices } from '@playwright/test';

/**
 * ReliefLink browser tests.
 * Requires the Laravel dev server running on port 8000 (php artisan serve).
 * Run with: npx playwright test
 */
export default defineConfig({
    testDir: './tests/browser',
    timeout: 30000,
    retries: 0,
    workers: 1,
    use: {
        baseURL: 'http://127.0.0.1:8000',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
    ],
});
