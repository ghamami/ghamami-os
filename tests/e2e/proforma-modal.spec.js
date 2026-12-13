import { expect, test } from '@playwright/test';

const username = process.env.E2E_ADMIN_USERNAME;
const password = process.env.E2E_ADMIN_PASSWORD;

test.beforeEach(async ({ page }) => {
    if (!username || !password) {
        throw new Error('متغیرهای E2E_ADMIN_USERNAME و E2E_ADMIN_PASSWORD باید تنظیم شوند.');
    }

    page.__browserMessages = [];
    page.__expectedConsoleErrors = [];
    page.__modalNetwork = [];
    await page.addInitScript(() => {
        window.__modalEvents = [];
        window.addEventListener('modal-opened', (event) => {
            window.__modalEvents.push({
                name: event.detail?.name,
                payload: event.detail?.payload,
                time: new Date().toISOString(),
            });
        });
    });
    page.on('console', (message) => {
        page.__browserMessages.push(`console.${message.type()}: ${message.text()}`);
    });
    page.on('pageerror', (error) => page.__browserMessages.push(`pageerror: ${error.message}`));
    page.on('request', (request) => {
        const url = new URL(request.url());
        if (url.pathname.startsWith('/proformas')) {
            page.__modalNetwork.push({ phase: 'request', method: request.method(), url: `${url.pathname}${url.search}` });
        }
    });
    page.on('response', async (response) => {
        const url = new URL(response.url());
        if (!url.pathname.startsWith('/proformas')) return;
        const contentType = response.headers()['content-type'] || '';
        let preview = '';
        try {
            preview = (await response.text())
                .replace(/(<meta name="csrf-token" content=")[^"]+(")/gi, '$1[redacted]$2')
                .slice(0, 300);
        } catch {
            preview = '[body unavailable]';
        }
        page.__modalNetwork.push({
            phase: 'response',
            status: response.status(),
            type: contentType,
            url: `${url.pathname}${url.search}`,
            preview,
        });
    });

    await page.goto('/login');
    await page.locator('#username').fill(username);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: /ورود/ }).click();
    await expect(page).not.toHaveURL(/\/login(?:\?|$)/);
    page.__modalNetwork = [];
    page.__readModalEvents = () => page.evaluate(() => window.__modalEvents || []);
});

test.afterEach(async ({ page }) => {
    const modalInnerHTML = await page.locator('[role="dialog"] [aria-live="polite"]').innerHTML().catch(() => '[modal content unavailable]');
    const diagnostics = {
        consoleAndPageErrors: page.__browserMessages || [],
        modalEvents: await page.__readModalEvents?.() || [],
        network: page.__modalNetwork || [],
        modalInnerHTML: modalInnerHTML.slice(0, 1200),
        modalText: await page.locator('[role="dialog"] [aria-live="polite"]').innerText().catch(() => ''),
        proformaComponent: await page.evaluate(() => {
            const host = document.querySelector('[x-data^="proformaModal"]');
            if (!host || !window.Alpine) return null;
            const state = window.Alpine.$data(host);
            return {
                hasContentRef: Boolean(state.content),
                contentTag: state.content?.tagName ?? null,
                hostRefsContent: Boolean(state.$refs?.content),
            };
        }).catch(() => null),
    };
    console.log(`E2E modal diagnostics: ${JSON.stringify(diagnostics)}`);
    const runtimeErrors = page.__browserMessages?.filter((message) => message.startsWith('console.error:') || message.startsWith('pageerror:')) || [];
    expect(runtimeErrors).toHaveLength(page.__expectedConsoleErrors.length);
    for (const expected of page.__expectedConsoleErrors) {
        expect(runtimeErrors.some((message) => message.includes(expected))).toBe(true);
    }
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
    let releaseModalResponse;
    const modalResponseReleased = new Promise((resolve) => { releaseModalResponse = resolve; });
    await page.route(/\/proformas\/\d+\/modal(?:\?|$)/, async (route) => {
        await page.waitForTimeout(250);
        releaseModalResponse();
        await route.continue();
    });
    await page.locator(`[data-proforma-open="${record.id}"]`).first().click();
    await expect(page).toHaveURL(new RegExp(`[?&]open=${record.id}(?:&|$)`));
    await expect(page.locator('#proforma-modal-content [role="status"]')).toBeVisible();
    await modalResponseReleased;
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

test('در خطای بارگذاری پیام خطا و تلاش مجدد نمایش داده می‌شود', async ({ page }) => {
    const record = await firstProforma(page);
    let attempts = 0;
    page.__expectedConsoleErrors.push(
        'Failed to load resource: the server responded with a status of 503',
        'Failed to load proforma modal content.',
    );
    await page.route(/\/proformas\/\d+\/modal(?:\?|$)/, async (route) => {
        attempts += 1;
        if (attempts === 1) {
            await route.fulfill({
                status: 503,
                contentType: 'application/json',
                body: JSON.stringify({ ok: false, message: 'temporary failure', data: null }),
            });
        } else {
            await route.continue();
        }
    });

    await page.locator(`[data-proforma-open="${record.id}"]`).first().click();
    const alert = page.locator('#proforma-modal-content [role="alert"]');
    await expect(alert).toContainText('بارگذاری اطلاعات انجام نشد');
    await page.getByRole('button', { name: 'تلاش مجدد' }).click();
    await expectModalLoaded(page, record.number);
    expect(attempts).toBe(2);
});
