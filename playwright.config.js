import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    retries: 0,
    reporter: 'list',
    use: {
        baseURL: process.env.E2E_BASE_URL || 'http://127.0.0.1:8000',
        browserName: 'chromium',
        headless: true,
        launchOptions: process.env.E2E_BROWSER_PATH
            ? { executablePath: process.env.E2E_BROWSER_PATH }
            : {},
        trace: 'retain-on-failure',
    },
});
