const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const out = path.join(root, 'storage/app/phase08');
const login = JSON.parse(fs.readFileSync(path.join(out, 'browser-login.json'), 'utf8'));
const results = { status: 'RUNNING', geometry: [], screenshots: [], exceptions: [] };
let browser;
(async () => {
    browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    page.on('pageerror', e => results.exceptions.push(e.message));
    await page.goto('http://127.0.0.1:8008/admin/login');
    await page.getByLabel('Email Address').fill(login.email);
    await page.getByLabel('Password', { exact: true }).fill(login.password);
    await page.getByRole('button', { name: 'Sign In', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await page.goto('http://127.0.0.1:8008/admin/pages/create');
    await page.getByLabel('Page title', { exact: true }).fill('[SYNTHETIC CMS] Responsive page fixture');
    await page.getByLabel('URL slug', { exact: true }).fill('synthetic-responsive-page');
    await page.getByLabel('Page body or listing introduction', { exact: true }).fill('<h2>Synthetic page content</h2><p>This is a responsive QA fixture only.</p>');
    await page.getByLabel('Revision note', { exact: true }).fill('Synthetic responsive QA.');
    await page.getByRole('button', { name: 'Save Draft', exact: true }).click();
    await page.waitForLoadState('networkidle');
    assert.equal(await page.locator('[role=alert]').count(), 0);
    await page.getByLabel('Publication or archival note', { exact: true }).fill('Synthetic responsive publication.');
    await page.getByText('Confirm this page action', { exact: true }).locator('..').locator('input').check();
    await page.getByRole('button', { name: 'Publish', exact: true }).click();
    await page.waitForLoadState('networkidle');
    const reader = await browser.newPage();
    reader.on('pageerror', e => results.exceptions.push(e.message));
    for (const width of [320,360,375,390,414,430,768,820,1024,1280,1366,1440,1920]) {
        await reader.setViewportSize({ width, height: 900 });
        for (const [key, route] of [['home','/'],['article','/news/synthetic-concurrency'],['category','/category/synthetic-concurrency'],['page','/pages/synthetic-responsive-page']]) {
            const response = await reader.goto('http://127.0.0.1:8008' + route);
            await reader.waitForLoadState('networkidle');
            assert.equal(response.status(), 200);
            const geometry = await reader.evaluate(() => ({ scroll: document.documentElement.scrollWidth, client: document.documentElement.clientWidth, h1: document.querySelectorAll('h1').length, broken: Array.from(document.images).filter(i => !i.complete || !i.naturalWidth).length }));
            results.geometry.push({ key, width, ...geometry });
            assert(geometry.scroll <= geometry.client, key + ' overflows at ' + width);
            assert.equal(geometry.h1, 1); assert.equal(geometry.broken, 0);
            if ([375,1440].includes(width) && key !== 'category') {
                const name = 'public-' + key + '-' + width + '.png';
                await reader.screenshot({ path: path.join(out, name), fullPage: true }); results.screenshots.push(name);
            }
        }
    }
    assert.equal(results.exceptions.length, 0);
    results.status = 'PASS';
    console.log(JSON.stringify({ status: results.status, checks: results.geometry.length, screenshots: results.screenshots.length }));
})().catch(e => { results.status = 'FAIL'; results.failure = e.stack; console.error(e.message); process.exitCode = 1; }).finally(async () => { fs.writeFileSync(path.join(out, 'public-responsive-results.json'), JSON.stringify(results,null,2)); if (browser) await browser.close(); });
