const assert = require('node:assert/strict');
const {execFile, execFileSync} = require('node:child_process');
const fs = require('node:fs');
const {promisify} = require('node:util');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const extended = process.env.SOCIAL_PHASE131_QA === '1';
const root = extended ? 'storage/app/phase13-1' : 'storage/app/phase13';
const origin = 'http://127.0.0.1:8013';
const login = JSON.parse(fs.readFileSync(root + '/browser-login.json'));
const fixture = (...args) => JSON.parse(execFileSync('php', ['tests/Browser/social-fixtures.php', ...args], {encoding: 'utf8', windowsHide: true}));
const asyncFixture = async (...args) => JSON.parse((await promisify(execFile)('php', ['tests/Browser/social-fixtures.php', ...args], {windowsHide: true})).stdout);
const evidence = {scope: 'Isolated Laravel, MySQL, Chromium, and synthetic provider contracts', groups: [], geometry: [], console: [], network: []};
const pass = name => { evidence.groups.push(name); console.log(name + ' PASS'); };
let browser;
let page;

(async () => {
    browser = await chromium.launch({headless: true});
    evidence.browser = browser.version();
    page = await browser.newPage({viewport: {width: 1440, height: 1000}});
    page.setDefaultTimeout(10000);
    await page.route(url => url.origin !== origin, route => route.abort('blockedbyclient'));
    page.on('pageerror', error => evidence.console.push(error.message));
    page.on('console', message => { if (message.type() === 'error') evidence.console.push(message.text()); });
    page.on('response', response => {
        if (response.status() >= 400) evidence.network.push({path: new URL(response.url()).pathname, status: response.status()});
    });
    const load = async path => {
        const response = await page.goto(origin + path);
        await page.waitForLoadState('networkidle');
        return response;
    };
    const click = async (name, scope = page) => {
        await scope.getByRole('button', {name, exact: true}).click();
        await page.waitForLoadState('networkidle');
    };
    const authenticate = async email => {
        await page.getByLabel('Email Address', {exact: true}).fill(email);
        await page.getByLabel('Password', {exact: true}).fill(login.password);
        await click('Sign In');
    };
    const csrf = () => page.locator('meta[name=csrf-token]').getAttribute('content');
    const primary = () => page.locator('main').innerText();
    const account = name => page.locator('details').filter({has: page.locator('summary').filter({hasText: name})});
    const confirm = (name, scope = page) => scope.getByRole('button', {name, exact: true}).locator('xpath=ancestor::form').locator('[name=confirm]').check();
    const destination = '/admin/social';
    const history = destination + '/deliveries';
    const settings = destination + '/settings';

    await load(destination);
    assert.match(page.url(), /\/admin\/login$/);
    await authenticate(login.email);
    await page.getByRole('link', {name: 'Social Distribution', exact: true}).click();
    await page.waitForLoadState('networkidle');
    assert.match(await primary(), /No destinations linked/);
    await load(settings);
    assert.match(await primary(), /Master switch: OFF/);
    pass('Guest redirect, owner navigation, and default off');

    const oauth = async (provider, label, expectedHost, expectedName) => {
        await load(destination);
        await confirm('Connect ' + label);
        const init = await page.request.post(origin + destination + '/connect/' + provider, {
            form: {_token: await csrf(), confirm: 'yes'}, maxRedirects: 0,
        });
        assert.equal(init.status(), 303);
        const remote = new URL(init.headers().location);
        assert.equal(remote.hostname, expectedHost);
        if (provider === 'x') assert.equal(remote.searchParams.get('code_challenge_method'), 'S256');
        const callback = destination + '/callback/' + provider + '?state=' + remote.searchParams.get('state') + '&code=synthetic-browser-code';
        await load(callback);
        assert.match(await primary(), /Confirm the authorized destination/);
        assert.match(await page.locator('#social-choice').innerText(), new RegExp(expectedName));
        await confirm('Confirm destination');
        await click('Confirm destination');
        assert.match(await account(expectedName).locator('summary').innerText(), /Posting disabled/);
        await load(callback);
        assert.match(await primary(), /invalid_authorization_state/);
    };
    await oauth('facebook', 'Facebook Pages', 'www.facebook.com', 'Fixture Facebook Page');
    await oauth('x', 'X', 'x.com', 'Fixture X Account');
    pass('Facebook and X callback, owned destination selection, and replay rejection');

    fixture('clear-admin-limit');
    await load(destination);
    await page.locator('summary').filter({hasText: 'Verify Telegram channel'}).click();
    await page.locator('#telegram-destination').fill('@fixture_news');
    await page.locator('#telegram-token').fill('12345678:synthetic_telegram_fixture_1234');
    await confirm('Verify and link Telegram');
    await click('Verify and link Telegram');
    assert.match(await account('Fixture News Channel').locator('summary').innerText(), /Posting disabled/);
    assert.doesNotMatch(await page.locator('html').innerHTML(), /synthetic_telegram_fixture_1234/);
    for (const name of ['Fixture Facebook Page', 'Fixture X Account', 'Fixture News Channel']) {
        await account(name).locator('summary').click();
        await account(name).getByLabel('Enable for new publication events').check();
        await account(name).getByLabel('Post language').selectOption('en');
        await confirm('Save destination', account(name));
        await click('Save destination', account(name));
        assert.match(await account(name).locator('summary').innerText(), /Posting enabled/);
    }
    await account('Fixture News Channel').locator('summary').click();
    await confirm('Verify permissions', account('Fixture News Channel'));
    await click('Verify permissions', account('Fixture News Channel'));
    await account('Fixture X Account').locator('summary').click();
    await confirm('Refresh credential', account('Fixture X Account'));
    await click('Refresh credential', account('Fixture X Account'));
    pass('Telegram permissions, credential masking, destination opt-in, and X refresh');

    await load(settings);
    assert.equal((await page.request.put(origin + settings, {form: {enabled: '1'}, maxRedirects: 0})).status(), 419);
    await page.getByLabel('Enable automatic social distribution').check();
    for (const id of ['facebook', 'telegram', 'x']) await page.locator('[name="platforms[]"][value="' + id + '"]').check();
    await page.locator('[name="categories[]"][value="' + login.category + '"]').check();
    await page.locator('[name="locales[]"][value=en]').check();
    for (const [field, value] of Object.entries({daily_limit: 20, account_daily_limit: 10, max_concurrent: 2, timezone: 'Asia/Dhaka'})) {
        await page.locator('[name=' + field + ']').fill(String(value));
    }
    await confirm('Save distribution settings');
    await click('Save distribution settings');
    assert.match(await primary(), /Master switch: ON/);
    pass('CSRF, master opt-in, platform and category scope, and attempt limits');

    const first = fixture('publish', 'synthetic-p13-recovery', 'recover');
    assert.equal(first.queued, 0);
    await load('/news/synthetic-p13-recovery');
    assert.match(await primary(), /Synthetic bulletin/);
    assert.equal(await page.locator('meta[property="og:type"]').getAttribute('content'), 'article');
    assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'), origin + '/news/synthetic-p13-recovery');
    const tick = fixture('scheduler');
    assert.equal(tick.events, 1);
    assert.equal(tick.queued, 3);
    assert.deepEqual(fixture('workers'), {worker_invocations: 3, remaining: 0});
    assert.equal(fixture('fanout', String(first.event)).created, 0);
    const completed = fixture('inspect').deliveries;
    assert.equal(completed.length, 3);
    assert(completed.every(row => row.status === 'delivered' && row.attempt_count === 1 && row.remote_post_id));
    pass('Public article, scheduler outbox recovery, three database worker sends, and event replay');

    const second = fixture('publish', 'synthetic-p13-concurrency');
    assert.equal(second.queued, 1);
    assert.equal(fixture('fanout', String(second.event)).created, 3);
    const secondRows = fixture('inspect').deliveries.filter(row => row.publication_event_id === second.event);
    const telegram = secondRows.find(row => row.social_account.platform === 'telegram');
    const facebook = secondRows.find(row => row.social_account.platform === 'facebook');
    const runAt = String((Date.now() + 1700) / 1000);
    const race = await Promise.all([asyncFixture('concurrent', String(telegram.id), runAt), asyncFixture('concurrent', String(telegram.id), runAt)]);
    assert.deepEqual(race.map(row => row.requests).sort(), [0, 1]);
    evidence.concurrentProviderRequests = race;
    await load(history + '/' + facebook.id);
    await confirm('Cancel pending delivery');
    await click('Cancel pending delivery');
    assert.match(await primary(), /operator_cancelled/);
    const unknown = fixture('simulate-interruption');
    assert.equal(unknown.status, 'unknown');
    await load(history + '/' + unknown.id);
    await page.getByLabel('Investigation findings').fill('Provider receipt remains unconfirmed.');
    await confirm('Reconcile unknown outcome');
    await click('Reconcile unknown outcome');
    assert.match(await primary(), /worker_outcome_unknown/);
    assert.equal(await page.getByRole('button', {name: 'Queue eligible retry'}).count(), 0);
    assert.equal(fixture('workers').remaining, 0);
    assert.equal(fixture('inspect').failed_jobs, 0);
    pass('Two-process delivery claim, pending cancellation, and interrupted outcome review');

    await load(history);
    await page.getByLabel('Status', {exact: true}).selectOption('delivered');
    await page.getByLabel('Platform', {exact: true}).selectOption('telegram');
    await click('Filter deliveries');
    assert.equal(await page.locator('main article').count(), 2);
    assert.match(await primary(), /Fixture News Channel/);
    const detail = history + '/' + telegram.id;
    await load(detail);
    assert.equal(await page.getByRole('link', {name: 'Open provider post'}).getAttribute('href'), 'https://t.me/fixture_news/241');
    pass('Delivery filters, attempt evidence, and persisted receipt link');

    await page.getByRole('link', {name: 'Public social links'}).click();
    await page.waitForLoadState('networkidle');
    await page.getByLabel('Label', {exact: true}).fill('Fixture public profile');
    await page.locator('#menu_group').selectOption('social');
    await page.getByLabel('Type', {exact: true}).selectOption('external');
    await page.getByLabel('External URL', {exact: true}).fill('https://t.me/fixture_news');
    await click('Add item');
    await load('/');
    assert.equal(await page.locator('footer').getByRole('link', {name: 'Fixture public profile'}).getAttribute('href'), 'https://t.me/fixture_news');
    pass('Existing settings interface and public footer profile link');

    if (extended) {
        for (const [provider, label, host, name] of [
            ['instagram', 'Instagram', 'www.instagram.com', 'fixture_instagram'],
            ['linkedin', 'LinkedIn', 'www.linkedin.com', 'Fixture LinkedIn Member'],
            ['threads', 'Threads', 'threads.com', 'fixture_threads'],
            ['pinterest', 'Pinterest', 'www.pinterest.com', 'Fixture Public Board'],
        ]) {
            fixture('clear-admin-limit');
            await oauth(provider, label, host, name);
        }
        await load(destination);
        for (const name of ['fixture_instagram', 'Fixture Public Board']) {
            await account(name).locator('summary').click();
            assert.match(await account(name).innerText(), /approved public image is required/);
        }
        assert.doesNotMatch(await page.locator('html').innerHTML(), /synthetic-(instagram|threads|linkedin|pinterest)-(long|secret|refresh)/);
        pass('Four priority OAuth grants, explicit destination confirmation, replay rejection, and image requirement');

        fixture('clear-admin-limit');
        for (const name of ['fixture_threads', 'Fixture LinkedIn Member']) {
            await load(destination);
            await account(name).locator('summary').click();
            await account(name).getByLabel('Enable for new publication events').check();
            await confirm('Save destination', account(name));
            await click('Save destination', account(name));
            assert.match(await account(name).locator('summary').innerText(), /Posting enabled/);
        }
        await load(settings);
        for (const id of ['facebook', 'telegram', 'x']) await page.locator('[name="platforms[]"][value="' + id + '"]').uncheck();
        for (const id of ['threads', 'linkedin']) await page.locator('[name="platforms[]"][value="' + id + '"]').check();
        await confirm('Save distribution settings');
        await click('Save distribution settings');
        const extension = fixture('publish', 'synthetic-p13-priority');
        assert.equal(extension.queued, 1);
        assert.equal(fixture('workers').remaining, 0);
        const rows = () => fixture('inspect').deliveries.filter(row => row.publication_event_id === extension.event);
        assert.equal(rows().length, 2);
        const thread = rows().find(row => row.social_account.platform === 'threads');
        assert.equal(thread.status, 'queued');
        assert.equal(thread.remote_post_id, null);
        const threadDetail = history + '/' + thread.id;
        await load(threadDetail);
        assert.match(await primary(), /Provider media\s+Ready/);
        await page.getByText('Delivery payload preview', {exact: true}).click();
        assert.match(await primary(), /synthetic-p13-priority\?locale=en/);
        assert.equal(fixture('workers', 'advance-media').remaining, 0);
        assert(rows().every(row => row.status === 'delivered' && row.remote_post_id));
        assert.equal(fixture('inspect').failed_jobs, 0);
        evidence.priorityReceipts = rows().map(row => ({platform: row.social_account.platform, status: row.status, attempts: row.attempt_count}));
        pass('Priority platform opt-in, managed payload preview, staged queue recovery, and independent final receipts');
    }

    for (const width of [320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440, 1920]) {
        await page.setViewportSize({width, height: 900});
        for (const path of [destination, settings, history, detail, '/news/synthetic-p13-recovery']) {
            await load(path);
            const metrics = await page.evaluate(() => ({
                client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth, headings: document.querySelectorAll('h1').length,
            }));
            evidence.geometry.push({width, path, ...metrics});
            assert(metrics.client >= metrics.scroll, 'Overflow: ' + path + ' at ' + width);
            assert.equal(metrics.headings, 1, path);
        }
        if ([375, 1440].includes(width)) {
            await load(destination);
            await page.screenshot({path: root + '/destinations-' + width + '.png', fullPage: true});
            await load(history);
            await page.screenshot({path: root + '/deliveries-' + width + '.png', fullPage: true});
        }
    }
    pass('Five screens at thirteen widths, with one primary heading and no horizontal overflow');

    fixture('clear-admin-limit');
    await load(destination);
    await account('Fixture X Account').locator('summary').click();
    await confirm('Revoke X grant', account('Fixture X Account'));
    await click('Revoke X grant', account('Fixture X Account'));
    assert.match(await account('Fixture X Account').locator('summary').innerText(), /revoked/);
    await account('Fixture News Channel').locator('summary').click();
    await confirm('Disconnect locally', account('Fixture News Channel'));
    await click('Disconnect locally', account('Fixture News Channel'));
    assert.match(await account('Fixture News Channel').locator('summary').innerText(), /disconnected/);
    await click('Sign Out');
    assert.match(page.url(), /\/admin\/login$/);
    await authenticate(login.editor_email);
    assert.match(page.url(), /\/admin$/);
    assert.equal((await page.request.get(origin + destination, {maxRedirects: 0})).status(), 403);
    const unauthorized = await page.request.post(origin + destination + '/connect/facebook', {form: {_token: await csrf(), confirm: 'yes'}, maxRedirects: 0});
    assert.equal(unauthorized.status(), 403);
    await click('Sign Out');
    pass('X revocation, Telegram local disconnect, logout, and browser-session RBAC');

    assert.equal(evidence.console.length, 0);
    assert.equal(evidence.network.length, 0);
    evidence.result = 'PASS';
})().catch(async error => {
    evidence.result = 'FAIL';
    evidence.error = error.stack;
    console.error(error.stack);
    process.exitCode = 1;
    if (page) await page.screenshot({path: root + '/browser-failure.png', fullPage: true}).catch(() => {});
}).finally(async () => {
    fs.writeFileSync(root + '/browser-results.json', JSON.stringify(evidence, null, 2));
    if (browser) await browser.close();
});
