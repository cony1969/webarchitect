// Read-only browser checks. Run with PLAYWRIGHT_MODULE pointing to an installed Playwright.
const playwright = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = process.env.WA_COOKIE_TEST_URL || 'https://wa.conygroup.eu';
const origin = new URL(base).origin;
const key = 'wa_cookie_notice';
const notice = '[data-wa-cookie-notice]';
const ack = '[data-wa-cookie-ack]';
const settings = '.wa-cookie-footer [data-wa-cookie-settings]';
const reset = '[data-wa-cookie-reset]';
const results = [];

async function checkBrowser(type) {
    const browser = await type.launch({headless: true, executablePath: process.env.WA_COOKIE_BROWSER_EXECUTABLE || undefined});
    const contexts = [];
    const external = new Set();
    const badResponses = [];
    async function context(options = {}) {
        const ctx = await browser.newContext(options);
        contexts.push(ctx);
        ctx.on('request', request => {
            if (new URL(request.url()).origin !== origin) external.add(request.url());
        });
        ctx.on('response', response => {
            if (response.status() >= 400) badResponses.push(`${response.status()} ${response.url()}`);
        });
        return ctx;
    }
    try {
        const ctx = await context({viewport: {width: 1280, height: 900}});
        const page = await ctx.newPage();
        await page.goto(base, {waitUntil: 'networkidle'});
        await page.locator(notice).waitFor({state: 'visible'});
        assert.equal(await page.locator(notice).count(), 1);
        assert.equal(await page.locator(reset).isVisible(), false);
        assert.equal(await page.locator('html').getAttribute('lang'), 'sk');
        const beforeCookies = (await ctx.cookies()).map(c => c.name).sort();
        assert.deepEqual(beforeCookies, ['XSRF-TOKEN', 'wa_session']);
        const cookie = (await ctx.cookies()).find(c => c.name === 'wa_session');
        assert(cookie.httpOnly && cookie.secure && cookie.sameSite === 'Lax');
        assert(Math.abs(cookie.expires - Date.now() / 1000 - 120 * 60) < 15);
        const second = await ctx.newPage();
        await second.goto(base, {waitUntil: 'networkidle'});
        await page.locator(ack).click();
        await page.locator(notice).waitFor({state: 'hidden'});
        await second.locator(notice).waitFor({state: 'hidden'});
        await page.reload({waitUntil: 'networkidle'});
        assert.equal(await page.locator(notice).isVisible(), false);
        const state = await ctx.storageState();
        const returning = await context({storageState: state});
        const returnPage = await returning.newPage();
        await returnPage.goto(`${base}/login`, {waitUntil: 'networkidle'});
        assert.equal(await returnPage.locator(notice).isVisible(), false);
        await page.locator(settings).click();
        assert.equal(await page.locator('#wa-cookie-title').evaluate(el => el === document.activeElement), true);
        assert.equal(await page.locator(reset).isVisible(), true);
        await page.keyboard.press('Escape');
        assert.equal(await page.locator(notice).isVisible(), false);
        assert.equal(await page.locator(settings).evaluate(el => el === document.activeElement), true);
        await page.locator(settings).click();
        await page.locator(reset).click();
        await second.locator(notice).waitFor({state: 'visible'});
        assert.equal(await page.evaluate(k => localStorage.getItem(k), key), null);
        await page.reload({waitUntil: 'networkidle'});
        assert.equal(await page.locator(notice).isVisible(), true);
        await page.locator(ack).click();
        await second.evaluate(() => localStorage.clear());
        await page.locator(notice).waitFor({state: 'visible'});
        results.push(`${type.name()}: first visit, 120-minute secure cookies, acknowledgement, refresh, return visit, keyboard focus/Escape, reset and cross-tab clear passed`);

        for (const stored of ['invalid json', JSON.stringify({version: 999, acknowledgedAt: Date.now()}), JSON.stringify({version: 1, acknowledgedAt: Date.now() - 181 * 86400000}), JSON.stringify({version: 1, acknowledgedAt: Date.now() + 86400000})]) {
            await page.evaluate(([k, v]) => localStorage.setItem(k, v), [key, stored]);
            await page.reload({waitUntil: 'networkidle'});
            assert.equal(await page.locator(notice).isVisible(), true);
        }
        const blocked = await context();
        await blocked.addInitScript(() => {
            Object.defineProperty(window, 'localStorage', {get() {throw new DOMException('Disabled', 'SecurityError');}});
        });
        const blockedPage = await blocked.newPage();
        await blockedPage.goto(base, {waitUntil: 'networkidle'});
        assert.equal(await blockedPage.locator('[data-wa-cookie-storage]').isVisible(), true);
        await blockedPage.locator(ack).click();
        assert.equal(await blockedPage.locator(notice).isVisible(), false);
        await blockedPage.reload({waitUntil: 'networkidle'});
        assert.equal(await blockedPage.locator(notice).isVisible(), true);
        results.push(`${type.name()}: invalid, changed-version, expired, future and unavailable storage passed`);

        const mobile = await context({viewport: {width: 375, height: 667}, deviceScaleFactor: 1});
        const mobilePage = await mobile.newPage();
        for (const path of ['', '/login', '/register', '/forgot-password', '/cookies']) {
            await mobilePage.evaluate(() => localStorage.clear()).catch(() => {});
            await mobilePage.goto(base + path, {waitUntil: 'networkidle'});
            await mobilePage.locator(notice).waitFor({state: 'visible'});
            assert(await mobilePage.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `horizontal overflow: ${path}`);
            await mobilePage.locator(ack).click();
            await mobilePage.locator(settings).scrollIntoViewIfNeeded();
            const footer = await mobilePage.locator(settings).boundingBox();
            assert(footer && footer.y >= 0 && footer.y + footer.height <= 667, `footer viewport: ${path}`);
            await mobilePage.locator(settings).click();
            await mobilePage.locator(ack).click();
        }
        if (process.env.WA_COOKIE_SCREENSHOT_DIR) {
            await mobilePage.locator(settings).click();
            await mobilePage.screenshot({path: `${process.env.WA_COOKIE_SCREENSHOT_DIR}/${type.name()}-mobile.png`});
        }
        const nojs = await context({javaScriptEnabled: false});
        const policy = await nojs.newPage();
        await policy.goto(base + '/cookies', {waitUntil: 'networkidle'});
        assert(await policy.locator('h1').isVisible());
        assert(await policy.locator('table').isVisible());
        assert((await policy.locator('body').innerText()).includes('wa_cookie_notice'));
        await policy.locator(settings).click();
        assert.equal(new URL(policy.url()).hash, '#nastavenia');
        results.push(`${type.name()}: five mobile routes, footer reopening and policy without JavaScript passed`);

        if (process.env.WA_COOKIE_AUTH_FILE) {
            const auth = JSON.parse(fs.readFileSync(process.env.WA_COOKIE_AUTH_FILE, 'utf8'));
            const authCtx = await context({viewport: {width: 1280, height: 900}});
            await authCtx.addCookies([{name: auth.name, value: auth.value, url: base}]);
            // Never write real user settings while checking authenticated pages.
            await authCtx.route('**/*', route => ['GET', 'HEAD'].includes(route.request().method()) ? route.continue() : route.abort());
            const dashboard = await authCtx.newPage();
            for (const path of ['/dashboard', '/profile']) {
                await dashboard.goto(base + path, {waitUntil: 'networkidle'});
                assert.equal(new URL(dashboard.url()).pathname, path);
                assert.equal(await dashboard.locator(notice).count(), 0);
                assert.equal(await dashboard.locator(settings).count(), 0);
                assert.equal(await dashboard.locator('script[src*="cookie-notice.js"]').count(), 0);
            }
            await dashboard.goto(base + '/dashboard', {waitUntil: 'networkidle'});
            assert.equal(await dashboard.evaluate(async () => (await document.fonts.load('900 16px "Font Awesome 5 Free"')).length), 1, 'local icon font must load');
            const shell = await dashboard.locator('.app-container').boundingBox();
            assert(shell && Math.abs(shell.y + shell.height - 900) <= 1, 'workspace must reach the bottom of the viewport');
            results.push(`${type.name()}: authenticated dashboard/profile have no cookie controls and workspace fills viewport`);
        }
        assert.deepEqual([...external], [], 'unexpected third-party requests');
        assert.deepEqual(badResponses, [], 'failed HTTP requests');
        results.push(`${type.name()}: all observed network requests stayed on origin, without HTTP errors`);
    } finally {
        for (const ctx of contexts) await ctx.close();
        await browser.close();
    }
}
(async () => {
    for (const name of (process.env.WA_COOKIE_BROWSERS || 'chromium').split(',')) {
        await checkBrowser(playwright[name]);
    }
    console.log(JSON.stringify({status: 'passed', results}, null, 2));
})().catch(error => {console.error(error); process.exitCode = 1;});
