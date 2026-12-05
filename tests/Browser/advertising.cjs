const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const fs = require('node:fs');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const phase141 = process.env.ADSENSE_PHASE141 === '1';
const root = phase141 ? 'storage/app/phase14-1' : 'storage/app/phase14';
const origin = 'http://127.0.0.1:8014';
const state = JSON.parse(fs.readFileSync(root + '/fixture-state.json'));
const result = {scope: 'Isolated MySQL and local Chromium with synthetic advertising', groups: [], geometry: [], console: [], external: [], httpErrors: [], performance: []};
const inventory = '/admin/ads';
const article = '/news/phase14-one';
const category = '/category/phase14-qa';
const preferences = '/advertising-preferences';
const placements = {'Top banner': 'top', 'Left sidebar': 'left', 'Right sidebar': 'right', 'Inside articles': 'inline', 'Bottom banner': 'footer'};
const resetLimits = () => execFileSync('php', ['tests/Browser/advertising-fixtures.php', 'cache'], {windowsHide: true});
const pass = name => { result.groups.push(name); console.log(name + ' PASS'); };
const cmpGrant = {
    cmpId: 300, cmpStatus: 'loaded', eventStatus: 'tcloaded', gdprApplies: true,
    purpose: {consents: {1: true}}, vendor: {consents: {755: true}},
};
let browser;

async function addContext(viewport = {width: 1440, height: 960}, initialConsent = cmpGrant) {
    const context = await browser.newContext({viewport, serviceWorkers: 'block'});
    if (phase141) {
        await context.addInitScript(initial => {
            window.googlefc = {callbackQueue: {push: entry => entry.CONSENT_API_READY()}};
            window.__tcfapi = (command, version, listener) => {
                if (command !== 'addEventListener' || version !== 2) throw new Error('Unexpected fixture TCF call');
                window.emitAdSenseFixtureConsent = listener;
                if (initial) listener(initial, true);
            };
        }, initialConsent);
    }
    await context.route(url => url.origin !== origin, route => {
        result.external.push(new URL(route.request().url()).hostname);
        return route.abort('blockedbyclient');
    });
    const page = await context.newPage();
    page.setDefaultTimeout(9000);
    page.on('pageerror', error => result.console.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error' && !/net::ERR_BLOCKED_BY_CLIENT|status of (403|419)/.test(message.text())) {
            result.console.push(message.text());
        }
    });
    page.on('response', response => {
        if (response.status() >= 400 && response.status() !== 403 && response.status() !== 419) {
            result.httpErrors.push({path: new URL(response.url()).pathname, status: response.status()});
        }
    });
    return {context, page};
}

async function load(page, path) {
    const response = await page.goto(origin + path, {waitUntil: 'load'});
    assert.ok(response.ok(), path + ' returned ' + response.status());
    return response;
}

async function submit(page, name) {
    await Promise.all([page.waitForNavigation({waitUntil: 'load'}), page.getByRole('button', {name, exact: true}).click()]);
}

async function login(page, email) {
    await page.getByLabel('Email Address', {exact: true}).fill(email);
    await page.getByLabel('Password', {exact: true}).fill(state.password);
    await submit(page, 'Sign In');
}

async function consent(page, choice) {
    await load(page, preferences);
    await page.getByRole('radio', {name: choice, exact: true}).check();
    await submit(page, 'Save preference');
    assert.match(await page.getByRole('status').innerText(), /preference was saved/i);
}

async function screenshot(page, name) {
    await page.screenshot({path: root + '/' + name + '.png', animations: 'disabled', fullPage: true});
}

async function setControls(page, choices, publisher = false) {
    await load(page, inventory + '/controls');
    for (const [name, checked] of Object.entries(choices)) {
        await page.getByLabel(name, {exact: true}).setChecked(checked);
    }
    if (publisher) {
        await page.getByLabel('Publisher ID', {exact: true}).fill('ca-pub-0000000000000000');
        await page.getByLabel('Authorize this publisher’s Google DIRECT record in ads.txt', {exact: true}).check();
        await page.getByLabel('Authorize this publisher’s site verification meta tag', {exact: true}).check();
        await page.getByLabel(/Confirm ownership and authorization/).check();
    }
    await submit(page, 'Save controls');
    assert.match(await page.locator('main').innerText(), /Advertising controls saved/);
}

async function create(page, placement, slot, provider = 'direct') {
    await load(page, inventory + '/create');
    await page.getByLabel('Name', {exact: true}).fill('Synthetic ' + slot + ' inventory');
    await page.getByLabel('Provider', {exact: true}).selectOption(provider);
    await page.getByLabel('Placement', {exact: true}).selectOption({label: placement});
    if (provider === 'direct') {
        await page.getByLabel('Sponsor name', {exact: true}).fill('Synthetic sponsor ' + slot);
        await page.getByLabel('Public HTTPS destination', {exact: true}).fill('https://example.com/qa-sponsor');
        await page.getByLabel('Media Library ID', {exact: true}).fill(String(state.creatives[slot]));
    } else {
        await page.getByLabel('AdSense unit ID', {exact: true}).fill(slot === 'google-bottom' ? '2345678901' : '1234567890');
        await page.getByLabel('Priority', {exact: true}).fill('20');
    }
    if (slot !== 'inline') {
        await page.getByLabel('Homepage', {exact: true}).check();
        await page.getByRole('group', {name: 'Public page targets'}).getByLabel('Category', {exact: true}).check();
    }
    await page.getByLabel('News article', {exact: true}).check();
    await page.getByLabel('Enable advertisement', {exact: true}).check();
    await submit(page, 'Save advertisement');
    assert.match(page.url(), /\/admin\/ads\/\d+\/edit$/);
    assert.match(await page.locator('main').innerText(), /Advertisement saved/);
    return new URL(page.url()).pathname;
}

async function geometry(page, widths, view) {
    for (const width of widths) {
        await page.setViewportSize({width, height: 900});
        await page.waitForFunction(expected => innerWidth === expected, width);
        const data = await page.evaluate(() => {
            const main = document.querySelector('main').getBoundingClientRect();
            const slots = [...document.querySelectorAll('[data-ad-slot]')].filter(s => s.getClientRects().length).map(s => {
                const rect = s.getBoundingClientRect();
                return {slot: s.className, left: rect.left, right: rect.right, width: rect.width};
            });
            return {width: innerWidth, scrollWidth: document.documentElement.scrollWidth, main: main.width, slots};
        });
        assert.ok(data.scrollWidth <= width + 1, view + ' overflows at ' + width);
        assert.ok(data.main > 0);
        assert.ok(data.slots.every(slot => slot.left >= 0 && slot.right <= width + 1 && slot.width > 0));
        result.geometry.push({view, ...data});
    }
}

async function benchmark(condition, choice, {width = 1440, height = 960, delayMs = 0} = {}) {
    if (choice) resetLimits();
    for (const path of ['/', category, article]) {
        for (let run = 1; run <= 3; run++) {
            const {context, page} = await addContext({width, height});
            if (choice) await consent(page, choice);
            if (delayMs) {
                await page.route(/\/storage\/qa\/phase14-.*\.png$/, async route => {
                    await new Promise(resolve => setTimeout(resolve, delayMs));
                    await route.continue();
                });
            }
            await page.addInitScript(() => {
                window.adQaVitals = {lcpMs: null, cls: 0, longTaskMs: 0};
                new PerformanceObserver(list => {
                    window.adQaVitals.lcpMs = list.getEntries().at(-1)?.startTime ?? null;
                }).observe({type: 'largest-contentful-paint', buffered: true});
                new PerformanceObserver(list => {
                    for (const shift of list.getEntries()) if (!shift.hadRecentInput) window.adQaVitals.cls += shift.value;
                }).observe({type: 'layout-shift', buffered: true});
                new PerformanceObserver(list => {
                    for (const task of list.getEntries()) window.adQaVitals.longTaskMs += task.duration;
                }).observe({type: 'longtask', buffered: true});
            });
            const requests = [];
            page.on('request', request => requests.push(new URL(request.url()).pathname));
            const response = await load(page, path);
            await page.waitForTimeout(400 + delayMs);
            const measurements = await page.evaluate(() => {
                const navigation = performance.getEntriesByType('navigation')[0];
                return {
                    ...window.adQaVitals,
                    ttfbMs: navigation.responseStart,
                    domContentLoadedMs: navigation.domContentLoadedEventEnd,
                    loadMs: navigation.loadEventEnd,
                    mountedSlots: document.querySelectorAll('[data-ad-slot] a, .ad-fixture').length,
                    transferBytes: navigation.transferSize + performance.getEntriesByType('resource').reduce((bytes, r) => bytes + r.transferSize, 0),
                };
            });
            result.performance.push({condition, path, run, width, delayMs, ...measurements, requests: requests.length,
                databaseQueries: Number(response.headers()['x-phase14-queries']),
                adScriptRequests: requests.filter(path => path === '/assets/js/advertising.js').length,
                providerFixtureRequests: requests.filter(path => path === '/__adsense_fixture.js').length,
                creativeRequests: requests.filter(path => path.startsWith('/storage/qa/phase14-')).length});
            await context.close();
        }
    }
}

(async () => {
    browser = await chromium.launch({headless: true});
    result.browser = browser.version();
    const {page: admin} = await addContext();
    await load(admin, inventory);
    assert.match(admin.url(), /\/admin\/login$/);
    await login(admin, state.email);
    await admin.getByRole('link', {name: 'Advertising', exact: true}).click();
    assert.match(await admin.locator('main').innerText(), /No advertisements match/);
    await load(admin, inventory + '/controls');
    assert.equal(await admin.getByLabel('Enable advertising', {exact: true}).isChecked(), false);
    assert.ok(await admin.getByText('Google Privacy & Messaging. Isolated testing only.', {exact: true}).isVisible());
    assert.ok(await admin.getByText('Disabled in the owner proposal. Managed in AdSense.', {exact: true}).isVisible());
    const noCsrf = await admin.request.put(origin + inventory + '/controls', {form: {master: '1'}, maxRedirects: 0});
    assert.equal(noCsrf.status(), 419);
    const {context: editorContext, page: editor} = await addContext();
    await load(editor, '/admin/login');
    await login(editor, state.editor_email);
    assert.equal((await editor.goto(origin + inventory + '/reports')).status(), 403);
    await editorContext.close();
    pass('Owner access, default OFF, editor denial and actual CSRF middleware');
    resetLimits();

    const directPaths = {};
    for (const [placement, slot] of Object.entries(placements)) {
        directPaths[slot] = await create(admin, placement, slot);
    }
    await load(admin, directPaths.top);
    await admin.getByLabel('Name', {exact: true}).fill('Synthetic top updated');
    await submit(admin, 'Save advertisement');
    await admin.getByRole('link', {name: 'Preview', exact: true}).click();
    await admin.waitForLoadState('load');
    assert.equal(await admin.getByAltText('Synthetic top sponsor fixture').count(), 1);
    await screenshot(admin, 'admin-direct-preview');
    await load(admin, inventory);
    await admin.getByLabel('Provider', {exact: true}).selectOption('direct');
    await admin.getByLabel('Placement', {exact: true}).selectOption('header_banner');
    await submit(admin, 'Filter');
    assert.equal(await admin.getByRole('row').count(), 2);
    await admin.getByRole('link', {name: 'Clear', exact: true}).click();
    await admin.waitForLoadState('load');
    assert.equal(await admin.getByRole('row').count(), 6);
    pass('All five placements created through UI, edit, preview, filter and reset');
    resetLimits();

    await setControls(admin, {
        'Enable advertising': false, 'Enable direct sponsorship': true, 'Enable isolated Google display fixtures': false,
        'Allow homepage and category placements on eligible editorial listings': true,
        ...Object.fromEntries(Object.keys(placements).map(label => [label, true])),
    }, true);
    const sellers = await admin.request.get(origin + '/ads.txt');
    assert.equal(sellers.status(), 200);
    assert.equal(await sellers.text(), 'google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0\n');
    await load(admin, inventory + '/review');
    await admin.getByLabel('Published article ID', {exact: true}).fill(String(state.article_ids[0]));
    await submit(admin, 'Load article');
    await admin.getByText(/en · Synthetic report one/).click();
    await submit(admin, 'Approve this copy for banners');
    assert.match(await admin.locator('main').innerText(), /Eligible copy approved/);
    await geometry(admin, [320, 375, 768, 1024, 1280, 1440, 1920], 'admin review');
    await screenshot(admin, 'admin-review-desktop');
    await benchmark('master-off', null);
    pass('Independent seller publishing, article approval, admin responsive geometry and OFF performance');

    resetLimits();
    await setControls(admin, {'Enable advertising': true});
    const {context: visitorContext, page: visitor} = await addContext({width: 375, height: 850});
    const requests = [];
    visitor.on('request', request => requests.push(new URL(request.url()).pathname));
    await load(visitor, '/');
    assert.equal(await visitor.locator('[data-ad-slot]').count(), 0);
    assert.ok(!(await visitorContext.cookies()).some(cookie => cookie.name === 'advertising_preference'));
    await consent(visitor, 'Allow');
    const clear = await load(visitor, '/');
    assert.match(clear.headers()['cache-control'], /no-store/);
    assert.equal(await visitor.locator('[data-ad-slot] a').count(), 2);
    assert.equal(await visitor.locator('.ad-rails a[href="https://example.com/qa-sponsor"]').count(), 0);
    assert.ok(!requests.some(path => /phase14-(left|right)\.png$/.test(path)));
    await screenshot(visitor, 'public-home-mobile');
    await geometry(visitor, [320, 375, 768, 1024, 1280, 1440, 1920], 'public home');
    await visitor.waitForFunction(() => document.querySelectorAll('[data-ad-slot] a').length === 4);
    await screenshot(visitor, 'public-home-wide');
    await visitor.setViewportSize({width: 375, height: 850});
    await visitor.setViewportSize({width: 1440, height: 960});
    assert.equal(await visitor.locator('[data-ad-slot] a').count(), 4);
    assert.equal(requests.filter(path => path.includes('advertising.js')).length, 1);
    await load(visitor, article);
    assert.equal(await visitor.locator('.article-body > p + [data-ad-slot] + p').count(), 1);
    await screenshot(visitor, 'public-article-inline');
    await geometry(visitor, [320, 375, 768, 1024, 1280, 1440, 1920], 'public article');
    await load(visitor, category + '?locale=bn');
    assert.equal(await visitor.locator('html').getAttribute('lang'), 'bn');
    assert.ok(await visitor.getByRole('complementary', {name: 'বিজ্ঞাপন'}).first().isVisible());
    await geometry(visitor, [320, 375, 768, 1024, 1280, 1440, 1920], 'public category Bengali');
    await screenshot(visitor, 'public-category-bengali');
    pass('Explicit consent, isolated cache policy, narrow rail suppression, resize deduplication, inline and Bengali');
    await benchmark('direct-consented', 'Allow');
    await benchmark('direct-declined', 'Decline');
    await benchmark('mobile-consented', 'Allow', {width: 375, height: 850});
    await benchmark('slow-creatives', 'Allow', {delayMs: 350});
    resetLimits();
    await consent(visitor, 'Decline');
    await load(visitor, article);
    assert.equal(await visitor.locator('[data-ad-slot]').count(), 0);
    await screenshot(visitor, 'public-preferences-withdrawal');
    pass('Changing preferences withdraws ads and consent benchmarks');

    const {context: blockedContext, page: blocked} = await addContext();
    await blocked.route(/\/storage\/qa\/phase14-.*\.png$/, route => route.abort('blockedbyclient'));
    await consent(blocked, 'Allow');
    await load(blocked, article);
    assert.ok(await blocked.getByRole('heading', {name: 'Synthetic report one'}).isVisible());
    await blocked.locator('.ad-slot-header_banner a').waitFor({state: 'detached'});
    await blockedContext.close();
    pass('Blocked creative leaves article readable with reserved layout');

    resetLimits();
    const googlePath = await create(admin, 'Top banner', 'google', 'adsense');
    await admin.getByRole('link', {name: 'Preview', exact: true}).click();
    await admin.waitForLoadState('load');
    assert.match(await admin.locator('pre').innerText(), /adsbygoogle/);
    assert.equal(await admin.locator('ins, script[src*="googlesyndication"]').count(), 0);
    await screenshot(admin, 'admin-google-inert-preview');
    if (phase141) await create(admin, 'Bottom banner', 'google-bottom', 'adsense');
    await setControls(admin, {'Enable isolated Google display fixtures': true});
    await consent(visitor, 'Allow');
    const adResponse = await load(visitor, '/');
    assert.ok(await visitor.getByText('Isolated advertisement fixture', {exact: true}).first().isVisible());
    assert.equal(await visitor.locator('script[src*="googlesyndication"]').count(), 0);
    if (phase141) {
        await visitor.waitForFunction(() => window.adsenseFixtureMounts === 2);
        assert.match(adResponse.headers()['content-security-policy'], /'strict-dynamic'/);
        assert.match(adResponse.headers()['cache-control'], /no-store/);
        assert.equal(await visitor.locator('script[src$="/__adsense_fixture.js"]').count(), 1);
        await visitor.setViewportSize({width: 375, height: 850});
        await visitor.setViewportSize({width: 1920, height: 900});
        assert.equal(await visitor.evaluate(() => window.adsenseFixtureMounts), 2);
        await consent(visitor, 'Decline');
        await load(visitor, '/');
        assert.equal(await visitor.locator('script[src$="/__adsense_fixture.js"]').count(), 0);
        await consent(visitor, 'Allow');
        await visitor.route('**/__adsense_fixture.js', async route => {
            await new Promise(resolve => setTimeout(resolve, 350));
            await route.continue();
        });
        await load(visitor, '/');
        await visitor.waitForFunction(() => window.adsenseFixtureMounts === 2);
        await visitor.unroute('**/__adsense_fixture.js');
        await visitor.route('**/__adsense_fixture.js', route => route.abort('blockedbyclient'));
        await load(visitor, '/');
        await visitor.waitForFunction(() => document.querySelectorAll('ins[data-google-script]').length === 0);
        assert.ok(await visitor.getByRole('heading', {level: 1}).isVisible());
        await visitor.unroute('**/__adsense_fixture.js');
        await load(visitor, '/');
    } else {
        assert.equal(await visitor.locator('ins').count(), 0);
    }
    await screenshot(visitor, 'public-google-fixture');
    await benchmark('google-inert-fixture', 'Allow');
    pass(phase141 ? 'AdSense one-script loader, nonce, consent, resize, delay and blocked-script fallback'
        : 'Google preview and isolated display require zero provider script or external requests');

    if (phase141) {
        const {context, page} = await addContext(undefined, null);
        const providerRequests = [];
        page.on('request', request => {
            if (new URL(request.url()).pathname === '/__adsense_fixture.js') providerRequests.push(request);
        });
        const emit = (data, success = true) => page.evaluate(
            ([signal, valid]) => window.emitAdSenseFixtureConsent(signal, valid), [data, success]);
        await consent(page, 'Allow');
        await load(page, '/');
        const units = page.locator('ins[data-google-script]');
        assert.equal(await page.locator('script[src="/__adsense_consent_fixture.js"]').count(), 1);
        assert.equal(await units.count(), 0);
        await emit({...cmpGrant, gdprApplies: false});
        await emit({...cmpGrant, eventStatus: 'cmpuishown'});
        await emit({...cmpGrant, cmpId: 1});
        await emit(cmpGrant, false);
        await emit({...cmpGrant, vendor: {consents: {755: false}}});
        assert.equal(await units.count(), 0);
        assert.equal(providerRequests.length, 0);

        await emit({...cmpGrant, eventStatus: 'useractioncomplete'});
        await page.waitForFunction(() => window.adsenseFixtureMounts === 2);
        await emit(cmpGrant);
        assert.equal(providerRequests.length, 1);
        await emit({...cmpGrant, eventStatus: 'useractioncomplete', purpose: {consents: {1: false}}});
        assert.equal(await units.count(), 0);
        assert.equal(await page.getByText('Isolated advertisement fixture', {exact: true}).count(), 0);
        await emit(cmpGrant);
        assert.equal(await units.count(), 0);
        assert.equal(await page.evaluate(() => window.adsenseFixtureMounts), 2);

        let finishLoader;
        const holdLoader = new Promise(resolve => { finishLoader = resolve; });
        await page.route('**/__adsense_fixture.js', async route => {
            await holdLoader;
            await route.continue();
        });
        try {
            await page.reload({waitUntil: 'domcontentloaded'});
            const request = page.waitForRequest('**/__adsense_fixture.js');
            await emit(cmpGrant);
            const loader = await request;
            await emit({...cmpGrant, purpose: {consents: {1: false}}});
            assert.equal(await units.count(), 0);
            finishLoader();
            await (await loader.response()).finished();
            await page.waitForLoadState('load');
            assert.equal(await page.evaluate(() => window.adsenseFixtureMounts ?? 0), 0);
            await emit(cmpGrant);
            await page.waitForFunction(() => window.adsenseFixtureMounts === 2);
            assert.equal(providerRequests.length, 2);
        } finally {
            finishLoader();
            await context.close();
        }
        pass('Google Privacy & Messaging fixture denies pending and invalid signals, grants and revokes consent');
    }

    resetLimits();
    await load(admin, googlePath);
    await admin.getByLabel(/Confirm archive/).check();
    await submit(admin, 'Archive advertisement');
    assert.match(await admin.locator('main').innerText(), /Advertisement archived/);
    await load(admin, inventory + '/reports');
    assert.match(await admin.locator('main').innerText(), /Provider reporting is disconnected/);
    assert.match(await admin.locator('main').innerText(), /archived/);
    await geometry(admin, [320, 375, 768, 1024, 1280, 1440, 1920], 'admin history');
    await screenshot(admin, 'admin-history');
    await load(admin, inventory + '/review?article_id=' + state.article_ids[0]);
    await submit(admin, 'Hold advertising');
    await load(visitor, article);
    assert.equal(await visitor.locator('[data-ad-slot]').count(), 0);
    pass('Archival, disconnected reporting, audit list and editorial hold');
    if (phase141) {
        resetLimits();
        await load(admin, inventory + '/reporting');
        const reportingHeading = admin.getByRole('heading', {name: 'AdSense accounts and reports'});
        assert.ok(await reportingHeading.isVisible());
        assert.ok(await admin.getByText('Isolated reporting fixture. Metrics on this page are simulated.').isVisible());
        await admin.getByLabel('Authorize a read-only AdSense reporting account').check();
        await admin.getByRole('button', {name: 'Connect reporting account'}).focus();
        assert.ok(await admin.getByRole('button', {name: 'Connect reporting account'}).evaluate(button => button === document.activeElement));
        await Promise.all([admin.waitForNavigation(), admin.keyboard.press('Enter')]);
        const authorization = admin.getByRole('link', {name: 'Continue with fixture'});
        assert.match(await authorization.getAttribute('href'), /^\/admin\/ads\/reporting\/callback\?state=[a-f0-9]{64}&code=fixture-reporting-authorization$/);
        await Promise.all([admin.waitForNavigation({waitUntil: 'load'}), authorization.click()]);
        await admin.getByLabel('Verified reporting account').selectOption('accounts/pub-0000000000000000');
        await submit(admin, 'Select account');
        const end = new Date(Date.now() - 86400000).toISOString().slice(0, 10);
        await admin.getByLabel('Sync start date').fill(end);
        await admin.getByLabel('Sync end date').fill(end);
        await submit(admin, 'Synchronize report');
        assert.match(await admin.locator('main').innerText(), /2 rows returned/);
        assert.ok(await admin.getByRole('cell', {name: 'USD'}).first().isVisible());
        assert.ok(await admin.getByRole('cell', {name: 'Unavailable'}).isVisible());
        await admin.getByLabel('Exact advertisement unit').fill('1234567890');
        await submit(admin, 'Filter reports');
        assert.equal(await admin.getByRole('cell', {name: '2345678901'}).count(), 0);
        await geometry(admin, [320, 375, 768, 1024, 1280, 1440, 1920], 'AdSense reporting');
        await screenshot(admin, 'admin-adsense-reporting');
        resetLimits();
        await admin.getByLabel('Confirm removal of locally stored reporting credentials').check();
        await admin.getByLabel('Also revoke the AdSense reporting grant with Google').check();
        await submit(admin, 'Disconnect reporting');
        assert.match(await admin.locator('main').innerText(), /reporting access disconnected/i);
        assert.ok(await admin.getByRole('cell', {name: 'USD'}).first().isVisible());
        assert.doesNotMatch(await admin.content(), /fixture-reporting-(?:access|refresh)/);
        pass('AdSense reporting keyboard authorization, PKCE callback, selection, sync, filters and disconnect');
    }
    assert.deepEqual(result.console, []);
    assert.deepEqual(result.httpErrors, []);
    assert.deepEqual(result.external, []);
})().catch(error => {
    result.failure = error.stack;
    console.error(error);
    process.exitCode = 1;
}).finally(async () => {
    if (browser) await browser.close();
    fs.writeFileSync(root + '/browser-results.json', JSON.stringify(result, null, 2));
});
