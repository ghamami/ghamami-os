import { expect, test } from '@playwright/test';

const username = process.env.E2E_ADMIN_USERNAME;
const password = process.env.E2E_ADMIN_PASSWORD;

test.beforeEach(async ({ page }) => {
    if (!username || !password) {
        throw new Error('متغیرهای E2E_ADMIN_USERNAME و E2E_ADMIN_PASSWORD باید تنظیم شوند.');
    }

    page.__browserErrors = [];
    page.on('console', (message) => {
        if (message.type() === 'error') page.__browserErrors.push(`console: ${message.text()}`);
    });
    page.on('pageerror', (error) => page.__browserErrors.push(`pageerror: ${error.message}`));

    await page.goto('/login');
    await page.locator('#username').fill(username);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: /ورود/ }).click();
    await expect(page).not.toHaveURL(/\/login(?:\?|$)/);
});

test.afterEach(async ({ page }) => {
    expect(page.__browserErrors || [], 'خطاهای ثبت‌شده در کنسول مرورگر').toEqual([]);
});

async function firstProforma(page) {
    await page.goto('/proformas');
    const link = page.locator('[data-proforma-open]').first();
    await expect(link, 'برای smoke test حداقل یک پیش‌فاکتور باید در فهرست باشد').toBeVisible();
    return {
        id: await link.getAttribute('data-proforma-open'),
        number: (await link.innerText()).trim(),
    };
}

async function expectModalLoaded(page, expectedText) {
    const dialog = page.getByRole('dialog', { name: 'جزئیات پیش‌فاکتور' });
    await expect(dialog).toBeVisible();
    const content = dialog.locator('[aria-live="polite"]');
    await expect(content).not.toContainText('در حال بارگذاری');
    await expect(content).toContainText(expectedText);
}

test('با کلیک روی ردیف پیش‌فاکتور، modal جزئیات پر می‌شود', async ({ page }) => {
    const record = await firstProforma(page);
    await page.locator(`[data-proforma-open="${record.id}"]`).first().click();
    await expect(page).toHaveURL(new RegExp(`[?&]open=${record.id}(?:&|$)`));
    await expectModalLoaded(page, record.number);
});

test('صفحهٔ رویدادها باز می‌شود و modal از آیتم feed بارگذاری می‌شود', async ({ page }) => {
    const record = await firstProforma(page);
    await page.goto('/proformas/activity');
    const search = page.locator('#activity-q');
    await expect(search).toBeVisible();
    await search.fill(record.number);
    const eventLink = page.locator('[data-proforma-open]').first();

    await expect(eventLink, `برای پیش‌فاکتور ${record.number} باید رویدادی در feed موجود باشد`)
        .toBeVisible({ timeout: 5000 });
    await eventLink.click();
    await expectModalLoaded(page, record.number);
});

test('deep-link با open=ID، modal را باز و جزئیات را بارگذاری می‌کند', async ({ page }) => {
    const record = await firstProforma(page);
    await page.goto(`/proformas?open=${encodeURIComponent(record.id)}`);
    await expectModalLoaded(page, record.number);
});
