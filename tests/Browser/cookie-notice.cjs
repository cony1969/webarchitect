// Run with PLAYWRIGHT_MODULE pointing to an available Playwright installation.
const {chromium, webkit} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.COOKIE_BASE_URL || 'https://webarchitect';
const origin = new URL(base).origin;
const key = 'webarchitect_cookie_notice';
const artifactDir = process.env.COOKIE_ARTIFACT_DIR || '/tmp/webarchitect-cookie-checks';
fs.mkdirSync(artifactDir, {recursive: true});
const results = [];

(async () => {
    for (const engine of (process.env.COOKIE_BROWSERS || 'chromium,webkit').split(',')) {
        const browser = await ({chromium, webkit}[engine]).launch({
            headless: true,
            ...(engine === 'chromium' ? {args: ['--no-sandbox', `--host-resolver-rules=MAP ${new URL(base).hostname} 127.0.0.1`]} : {}),
            ...(engine === 'webkit' && process.env.COOKIE_WEBKIT_EXECUTABLE ? {executablePath: process.env.COOKIE_WEBKIT_EXECUTABLE} : {}),
        });
        const checks = [], external = new Set(), failures = [], errors = [];
        async function context(options = {}) {
            const ctx = await browser.newContext({ignoreHTTPSErrors: true, ...options});
            ctx.on('page', p => p.on('pageerror', e => errors.push(e.message)));
            await ctx.route('**/*', async route => {
                const req = route.request(), url = new URL(req.url());
                if (url.origin !== origin) { external.add(url.origin); return route.abort(); }
                assert.equal(req.method(), 'GET', 'No form submissions or mutations during UI checks');
                const fixtures = {
                    '/__cookie_test_workspace': process.env.COOKIE_WORKSPACE_FIXTURE,
                    '/__cookie_test_profile': process.env.COOKIE_PROFILE_FIXTURE,
                };
                if (fixtures[url.pathname]) return route.fulfill({contentType: 'text/html', body: fs.readFileSync(fixtures[url.pathname])});
                // WebKit has no host resolver flag. Connect to the same vhost via loopback.
                if (engine === 'webkit') {
                    const response = await route.fetch({url: req.url().replace(origin, 'https://127.0.0.1'), headers: {...req.headers(), host: new URL(base).host}});
                    if (response.status() >= 400) failures.push(`${url.pathname}: ${response.status()}`);
                    return route.fulfill({response});
                }
                return route.continue();
            });
            ctx.on('response', response => { if (engine === 'chromium' && response.status() >= 400) failures.push(`${new URL(response.url()).pathname}: ${response.status()}`); });
            return ctx;
        }
        const ctx = await context(), p = await ctx.newPage();
        const visit = async (page, url) => { const response = await page.goto(base + url); assert.equal(response.status(), 200); await page.waitForLoadState('networkidle'); };
        const visible = async page => !(await page.locator('[data-cookie-notice]').getAttribute('hidden') !== null);
        await visit(p, '/');
        assert.equal(await visible(p), true);
        assert.equal(await p.locator('[data-cookie-notice]').count(), 1);
        assert.equal(await p.locator('[data-cookie-footer] a').count(), 2);
        assert.equal(await p.locator('[data-cookie-notice] button').count(), 1);
        await p.locator('[data-cookie-acknowledge]').focus();
        await p.keyboard.press('Enter');
        assert.equal(await visible(p), false);
        assert.equal(await p.locator('[data-cookie-settings]').evaluate(el => el === document.activeElement), true);
        await p.reload();
        assert.equal(await visible(p), false);
        const next = await ctx.newPage(); await visit(next, '/'); assert.equal(await visible(next), false);
        await p.close();
        await next.locator('[data-cookie-settings]').focus(); await next.keyboard.press('Enter');
        assert.equal(await visible(next), true);
        assert.equal(await next.locator('#wa-cookie-title').evaluate(el => el === document.activeElement), true);
        await next.locator('[data-cookie-acknowledge]').click();
        checks.push('First visit, keyboard controls, focus return, reload and next visit persistence, footer reopening');
        const second = await ctx.newPage(); await visit(second, '/');
        await next.evaluate(k => localStorage.removeItem(k), key);
        await second.waitForFunction(() => !document.querySelector('[data-cookie-notice]').hidden);
        await next.reload(); assert.equal(await visible(next), true);
        await next.locator('[data-cookie-acknowledge]').click();
        await second.waitForFunction(() => document.querySelector('[data-cookie-notice]').hidden);
        await next.evaluate(() => localStorage.clear());
        await second.waitForFunction(() => !document.querySelector('[data-cookie-notice]').hidden);
        for (const invalid of ['{broken', 'null', '{"version":1}', '{"version":2,"acknowledgedAt":"2026-11-03T12:00:00Z"}', '{"version":1,"acknowledgedAt":"invalid"}']) {
            await next.evaluate(({key, invalid}) => localStorage.setItem(key, invalid), {key, invalid});
            await next.reload(); assert.equal(await visible(next), true);
        }
        checks.push('Cross-tab dismissal and clearing; invalid JSON, invalid schema, old version and malformed timestamp');
        await next.locator('[data-cookie-acknowledge]').click();
        const cookies = (await ctx.cookies(base)).map(c => ({name: c.name, sameSite: c.sameSite, secure: c.secure, httpOnly: c.httpOnly}));
        assert.deepEqual(cookies.map(c => c.name).sort(), ['XSRF-TOKEN', 'laravel-session']);
        for (const route of ['/login', '/register', '/forgot-password', '/cookies', '/cookies?lang=en', '/cookies?lang=invalid']) {
            await visit(next, route);
            assert.equal(await next.locator('[data-cookie-footer]').count(), 1);
            assert.equal(await visible(next), false);
        }
        assert.equal(await next.locator('html').getAttribute('lang'), 'sk');
        await visit(next, '/cookies?lang=en');
        assert.equal(await next.locator('html').getAttribute('lang'), 'en');
        assert.match(await next.locator('main').innerText(), /400 days/);
        assert.match(await next.locator('main').innerText(), /120 minutes/);
        const restored = await context({storageState: await ctx.storageState()});
        const restoredPage = await restored.newPage();
        await visit(restoredPage, '/');
        assert.equal(await visible(restoredPage), false);
        await restored.close();
        checks.push('Auth pages, public information, SK/EN and invalid language fallback, actual cookies and lifetimes');
        for (const viewport of [{width: 320, height: 640}, {width: 390, height: 844}]) {
            await next.setViewportSize(viewport);
            for (const route of ['/', '/login', '/register', '/cookies']) {
                await visit(next, route);
                await next.locator('[data-cookie-footer] [data-cookie-settings]').click();
                assert.equal(await visible(next), true);
                await next.locator('[data-cookie-acknowledge]').scrollIntoViewIfNeeded();
                const box = await next.locator('[data-cookie-acknowledge]').boundingBox();
                assert.ok(box.x >= 0 && box.x + box.width <= viewport.width + 1);
                assert.ok(box.y >= 0 && box.y + box.height <= viewport.height + 1);
                assert.ok(await next.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${route} horizontal overflow`);
                if (viewport.width === 390) await next.screenshot({path: path.join(artifactDir, `${engine}-${route === '/' ? 'home' : route.slice(1)}-mobile.png`)});
                await next.locator('[data-cookie-acknowledge]').click();
                if (route === '/login' || route === '/register') assert.ok(await next.locator('input[name=email]').isVisible());
            }
        }
        checks.push('320px and 390px mobile: footer, notice, acknowledgement reachable, no horizontal overflow');
        if (process.env.COOKIE_WORKSPACE_FIXTURE && process.env.COOKIE_PROFILE_FIXTURE) {
            await next.setViewportSize({width: 1280, height: 800});
            await visit(next, '/__cookie_test_workspace');
            await next.locator('[data-cookie-footer] [data-cookie-settings]').click();
            const footerBox = await next.locator('[data-cookie-footer]').boundingBox();
            const noticeBox = await next.locator('[data-cookie-notice]').boundingBox();
            const appBox = await next.locator('.wa-cookie-workspace-content').boundingBox();
            assert.ok(appBox.y + appBox.height <= noticeBox.y + 1);
            assert.ok(noticeBox.y + noticeBox.height <= footerBox.y + 1);
            await next.locator('[data-cookie-acknowledge]').click();
            await next.evaluate(() => { const frame = document.createElement('iframe'); frame.src = '/__cookie_test_profile'; frame.id = 'profile-test'; document.body.append(frame); });
            const frame = next.frameLocator('#profile-test');
            await frame.locator('[data-cookie-footer]').waitFor({state: 'attached'});
            assert.equal(await frame.locator('[data-cookie-footer]').isVisible(), false);
            assert.equal(await frame.locator('[data-cookie-notice]').isVisible(), false);
            await next.screenshot({path: path.join(artifactDir, `${engine}-workspace.png`)});
            checks.push('Workspace and profile rendered with an in-memory user: reserved footer/notice space, no duplicate iframe notice');
        }
        await ctx.close();
        const blocked = await context();
        await blocked.addInitScript(() => {
            for (const method of ['getItem', 'setItem']) Storage.prototype[method] = () => { throw new DOMException('Disabled for test', 'SecurityError'); };
        });
        const b = await blocked.newPage(); await visit(b, '/'); assert.equal(await visible(b), true);
        await b.locator('[data-cookie-acknowledge]').click(); assert.equal(await visible(b), false);
        assert.equal(await b.locator('[data-cookie-storage-status]').isVisible(), true);
        await b.reload(); assert.equal(await visible(b), true); await blocked.close();
        checks.push('Unavailable storage: usable dismissal, visible explanation, shown again after reload');
        const nojs = await context({javaScriptEnabled: false}), n = await nojs.newPage();
        for (const lang of ['sk', 'en']) {
            await visit(n, `/cookies?lang=${lang}`);
            assert.equal(await n.locator('main h1').isVisible(), true);
            assert.match(await n.locator('main').innerText(), /Cony Group/);
            await n.locator('[data-cookie-footer] [data-cookie-settings]').click();
            assert.match(n.url(), /#settings$/);
        }
        await nojs.close(); checks.push('Information and settings link work without JavaScript in SK/EN');
        assert.deepEqual([...external], [], 'No requests to external services in any tested state');
        assert.deepEqual(failures, [], 'No failed HTTP assets or pages');
        // Keep pre-existing workspace Alpine issues separate from the cookie checks.
        const cookieErrors = errors.filter(e => /cookie-preferences|wa-cookie|webarchitect_cookie_notice/.test(e));
        assert.deepEqual(cookieErrors, []);
        results.push({engine, checks, externalRequests: [...external], failedRequests: failures, cookies, pageErrors: [...new Set(errors)]});
        fs.writeFileSync(path.join(artifactDir, 'results.json'), JSON.stringify(results, null, 2));
        await browser.close();
    }
    fs.writeFileSync(path.join(artifactDir, 'results.json'), JSON.stringify(results, null, 2));
    console.log(JSON.stringify(results, null, 2));
})().catch(error => { console.error(error); process.exit(1); });
