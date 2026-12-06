const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const base = 'http://127.0.0.1:8022';
const fixtureDirectory = 'storage/app/phase22-2/workspace-browser';
const out = process.env.WORKSPACE_EVIDENCE_DIR || fixtureDirectory;
fs.mkdirSync(out, { recursive: true });
const fixture = JSON.parse(fs.readFileSync(fixtureDirectory + '/login.json', 'utf8'));
const evidence = { checks: [], screenshots: [], geometry: [], accessibility: [], errors: [] };
const reset = () => execFileSync('php', ['tests/Browser/workspace-fixtures.php', 'rate-reset']);
const record = (name) => { evidence.checks.push(name); process.stdout.write(name + '\n'); };

(async () => {
    const browser = await chromium.launch();
    evidence.browser = browser.version();
    try {
        const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
        await context.route('https://x.com/**', (route) => route.fulfill({ contentType: 'text/html', body: '<h1>Intercepted fixture destination</h1>' }));
        const page = await context.newPage();
        page.setDefaultTimeout(8500);
        page.on('pageerror', (error) => evidence.errors.push(error.message));
        const main = page.locator('main');
        const button = (name) => main.getByRole('button', { name, exact: true });
        const label = (name) => main.getByLabel(name, { exact: true });
        const status = page.locator('[data-editor-status]');
        const result = page.locator('[data-editor-result]');
        const goto = async (path) => assert.equal((await page.goto(base + path)).status(), 200, path);
        const visible = async (locator) => locator.waitFor({ state: 'visible' });
        const shot = async (name) => {
            await page.screenshot({ path: out + '/' + name + '.png', fullPage: true });
            evidence.screenshots.push(name + '.png');
        };
        const csrf = () => page.locator('meta[name="csrf-token"]').getAttribute('content');

        await goto('/admin/login');
        await main.locator('[name=email]').fill(fixture.email);
        await main.locator('[name=password]').fill(fixture.password);
        await main.locator('button[type=submit]').click();
        await page.waitForURL(base + '/admin');

        for (const width of [1280, 768, 390, 320]) {
            await page.setViewportSize({ width, height: 800 });
            await goto('/admin');
            await page.evaluate(() => document.fonts.ready);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            assert.ok(await page.evaluate(() => [...document.fonts].some((font) =>
                font.family.includes('Font Awesome 6 Free') && font.weight === '900' && font.status === 'loaded')));
            const menu = page.getByRole('button', { name: 'Toggle menu' });
            if (width <= 860) {
                await menu.focus();
                await page.keyboard.press('Enter');
                await visible(page.locator('#workspace-menu.show'));
                await visible(page.getByRole('link', { name: 'Statistics', exact: true }));
                assert.equal(await menu.getAttribute('aria-expanded'), 'true');
            }
            await shot('dashboard-'+width);
        }
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.getByLabel('Search dashboard').fill('Global Language');
        await page.getByRole('search').getByRole('button', { name: 'Search' }).click();
        await main.getByRole('link', { name: 'Global Language' }).click();
        const defaultLanguage = label('Default language for public news pages');
        await defaultLanguage.selectOption('bn');
        await button('Save Language').click();
        await visible(main.getByRole('status').getByText('Global language saved.'));
        await goto('/');
        assert.equal(await page.locator('html').getAttribute('lang'), 'bn');
        await goto('/admin/settings/language');
        await defaultLanguage.selectOption('en');
        await button('Save Language').click();
        await visible(main.getByRole('status').getByText('Global language saved.'));
        await goto('/admin/settings/logo');
        await label('Font Awesome icon code').fill('<i class="fa-solid fa-newspaper"></i>');
        await button('Save Icon').click();
        await visible(page.locator('.workspace-brand .fa-newspaper'));
        await goto('/admin/research');
        await main.getByRole('link', { name: /Prepare Tomorrow/ }).click();
        assert.match(await label('Planned draft date (Asia/Dhaka)').inputValue(), /^\d{4}-\d{2}-\d{2}$/);
        await main.getByRole('link', { name: 'Post Schedule' }).click();
        await visible(main.getByRole('heading', { name: 'Scheduled posts' }));
        await goto('/admin/ai/providers');
        const tabs = main.getByRole('navigation', { name: 'Connection methods' });
        assert.deepEqual((await tabs.getByRole('link').allTextContents()).map((tab) => tab.trim()),
            ['API Key', 'Local', 'SSO Login', 'Open Router', 'OmniRouter', 'Custom Config']);
        record('Dashboard: desktop and mobile navigation, settings search, language, pasted icon, tomorrow planning and six AI Config tabs');

        await goto('/admin/settings/seo');
        const modes = main.getByRole('navigation', { name: 'Optimization mode' });
        assert.deepEqual(await modes.getByRole('link').allTextContents(), ['SEO/meta', 'AEO', 'GEO', 'SXO']);
        await modes.getByRole('link', { name: 'AEO', exact: true }).click();
        await label('Page URL').fill('/?locale=en');
        await label('Description').fill('Test newsroom answers for English readers.');
        await label('Banner image').selectOption(String(fixture.media_id));
        await label('Paste structured data code').fill('{"@context":"https://schema.org","@type":"WebPage","name":"Fixture newsroom"}');
        await button('Save SEO').click();
        await visible(main.getByRole('status').getByText('SEO profile saved.'));
        assert.equal(await label('Page URL').inputValue(), '/?locale=en');
        await goto('/?locale=en');
        const schemas = await page.locator('script[type="application/ld+json"]').allTextContents();
        const profile = schemas.map((schema) => JSON.parse(schema)).find((schema) => schema.name === 'Fixture newsroom');
        assert.equal(profile?.abstract, 'Test newsroom answers for English readers.');
        assert.ok(profile?.image.endsWith('/workspace-browser-pixel.png'));
        await goto('/?locale=bn');
        assert.doesNotMatch(await page.content(), /Test newsroom answers for English readers/);
        record('SEO & AI: saved a localized AEO URL with banner and pasted JSON-LD, then verified public readback');

        reset();
        await goto('/admin/ai/providers/create');
        await label('Display name').fill('Workspace fixture AI');
        await label('API key').fill('synthetic-workspace-ai-key');
        await label('Text model identifier').fill('workspace-fixture-model');
        await main.locator('input[name=is_active][type=checkbox]').check();
        await label('Daily request limit').fill('40');
        await button('Save Configuration').click();
        await page.waitForURL(/\/providers\/\d+\/edit$/);
        const providerUrl = new URL(page.url()).pathname;
        const provider = Number(providerUrl.split('/').at(-2));
        const connect = button('Connect');
        await connect.locator('..').locator('[name=confirm]').check();
        await connect.click();
        await page.waitForURL(/\/runs\/\d+$/);
        assert.match(await main.innerText(), /completed/);
        assert.match(await main.innerText(), /ISOLATED TEST RESULT/);
        await goto(providerUrl);
        assert.equal(await main.locator('input[type=password]').inputValue(), '');
        assert.doesNotMatch(await page.content(), /synthetic-workspace-ai-key/);
        await goto('/admin/ai/providers');
        await main.getByText('Default providers and models', { exact: true }).click();
        for (const task of ['draft', 'rewrite', 'translate', 'article_check', 'image', 'seo_optimize']) {
            await main.locator('#default-' + task).selectOption(String(provider));
        }
        await button('Save Editor Defaults').click();
        await visible(main.getByText('Editor defaults saved.'));
        record('A: Configured encrypted fixture key, Connect, verified model, and saved task defaults');

        await goto('/admin/news-editor');
        const workspaceHeadings = await main.locator('.news-editor > h1, .news-editor-section h2').allTextContents();
        assert.deepEqual(workspaceHeadings.map((heading) => heading.trim()), ['AI News Editor', 'News Editor', 'SEO & Metadata', 'Publication Settings']);
        assert.equal(await main.locator('.news-editor-tools button').count(), 6);
        await main.locator('.news-editor').screenshot({ path: out + '/07-reference-editor.png' });
        evidence.screenshots.push('07-reference-editor.png');
        const research = main.locator('#editor-research-settings');
        await button('RSS').click();
        await label('Research topic').fill('Harbor board evidence');
        await research.locator('[name="source_ids[]"][value="' + fixture.source_id + '"]').check();
        await research.locator('[name="source_ids[]"][value="' + fixture.independent_source_id + '"]').check();
        await research.locator('[name=confirm]').check();
        const researchPagePromise = context.waitForEvent('page');
        await button('Retrieve Evidence in a New Tab').click();
        const researchPage = await researchPagePromise;
        await researchPage.waitForLoadState();
        const reviewed = researchPage.locator('main');
        assert.match(await reviewed.innerText(), /Harbor board meets/);
        assert.match(await reviewed.innerText(), /Public session at the harbor/);
        await reviewed.getByLabel('Individual factual claim').fill('The harbor board met in public.');
        await reviewed.getByLabel('Event date/time with timezone (separate from publication date)').fill(new Date(Date.now() - 7200000).toISOString());
        await reviewed.getByLabel('I checked the event date against the cited evidence').check();
        await reviewed.getByLabel('Human verification findings and remaining uncertainty').fill('Compared both synthetic publisher accounts and confirmed the public meeting.');
        for (const [title, quote] of [
            ['Harbor board meets', 'The harbor board met in public.'],
            ['Public session at the harbor', 'Reporters observed the harbor board convene an open session.'],
        ]) {
            await reviewed.getByRole('button', { name: 'Add Evidence Link' }).click();
            const evidence = reviewed.locator('[data-repeat-row]').last();
            const choice = evidence.getByLabel('Evidence record').locator('option').filter({ hasText: title });
            await evidence.getByLabel('Evidence record').selectOption(await choice.getAttribute('value'));
            await evidence.getByLabel('Exact evidence quotation (maximum 1,000 characters)').fill(quote);
        }
        await reviewed.getByLabel('I inspected each cited excerpt and recorded support or contradiction accurately').check();
        await reviewed.getByRole('button', { name: 'Record Claim Assessment' }).click();
        await visible(reviewed.getByText(/Decision: ready for editorial/));
        await researchPage.close();
        record('Resource settings: approved RSS retrieval through existing research records');

        const details = main.locator('#editor-article-details');
        const showDetails = async () => {
            if (!await details.evaluate((element) => element.open)) await details.locator('summary').first().click();
        };
        const source = async (url, excerpt, existing = false) => {
            await showDetails();
            if (!existing) await button('Add source').click();
            const row = main.locator('[data-repeat-row]').last();
            await row.getByLabel('Original HTTPS URL').fill(url);
            await row.getByLabel('Publisher', { exact: true }).fill('Fixture official publisher');
            await row.getByLabel('Source type').selectOption('official');
            await row.getByLabel('Reviewed or retrieved time (UTC)').fill(new Date(Date.now() - 60000).toISOString().slice(0, 16));
            await row.getByLabel('Supporting evidence excerpt').fill(excerpt);
            await row.getByLabel('Verification and corroboration notes').fill('Checked fixture publisher record.');
        };
        const heading = 'Harbor board meeting';
        const body = 'The harbor board met in public.';
        const bodyField = label('Article Content');
        await bodyField.fill('Fixture text');
        await bodyField.selectText();
        await button('Underline').click();
        assert.equal(await bodyField.inputValue(), '<u>Fixture text</u>');
        await button('Undo').click();
        assert.equal(await bodyField.inputValue(), 'Fixture text');
        await button('Redo').click();
        assert.equal(await bodyField.inputValue(), '<u>Fixture text</u>');
        await bodyField.fill('');
        const apply = async () => button('Apply to Editor').click();
        const openPanel = async (name) => {
            const toggle = button(name);
            if (await toggle.getAttribute('aria-expanded') !== 'true') await toggle.click();
        };
        const start = async (name) => {
            const panels = { 'AI Rewrite': 'Run Rewrite', Translate: 'Run Translation', 'Generate Image': 'Generate Illustration', 'SEO Optimize': 'Run SEO Optimization' };
            if (panels[name]) await openPanel(name);
            const action = button(panels[name] || name);
            await action.click();
            const consent = page.locator('#editor-ai-consent');
            if (await consent.isVisible() && !await consent.isChecked()) {
                await consent.check();
                await action.click();
            }
        };
        await button('Refresh Reviewed Evidence').click();
        const choice = main.locator('#editor-research-options option[value^="Harbor board evidence"]');
        await choice.waitFor({ state: 'attached' });
        await label('Resource From').fill('Unknown research');
        await label('News topic / AI prompt').fill('Harbor board meeting');
        await label('Category').selectOption(String(fixture.category_id));
        await start('Generate News');
        await visible(status.getByText(/Choose reviewed research/));
        await label('Resource From').fill(await choice.getAttribute('value'));
        await main.getByLabel('Harbor board meets', { exact: true }).check();
        await start('Generate News');
        await visible(result.getByRole('heading', { name: heading }));
        await label('Resource From').fill('');
        await label('News topic / AI prompt').focus();
        record('Resource picker: reviewed two publisher feeds, rejected unknown research, refreshed and generated from selected evidence');
        await label('Source URL (Optional)').fill('https://publisher.workspace.example.test/harbor');
        await button('Generate News').click();
        await visible(status.getByText('Add the publisher, review time and evidence for the source URL.'));
        await source('https://publisher.workspace.example.test/harbor', body, true);
        await label('Category').selectOption(String(fixture.category_id));
        await label('News topic / AI prompt').fill('Fixture quota');
        await label('Headline').fill('Existing manual content');
        await start('Generate News');
        await visible(status.getByText('QUOTA EXCEEDED'));
        assert.equal(await label('Headline').inputValue(), 'Existing manual content');
        await label('News topic / AI prompt').fill('Harbor board meeting');
        await openPanel('Other');
        await label('Custom AI prompt').fill('Use a short, neutral opening.');
        await label('Content length preference').selectOption('brief');
        await start('Generate News');
        await visible(result.getByRole('heading', { name: heading }));
        await shot('01-generated-draft');
        await button('Save Generated Draft').click();
        await page.waitForURL(/\/news-editor\/articles\/\d+\?locale=en$/);
        const editorPath = new URL(page.url()).pathname;
        assert.equal(await label('Headline').inputValue(), heading);
        await main.locator('details > summary').filter({ hasText: /^Editorial workflow$/ }).click();
        assert.match(await main.innerText(), /Public state: draft/);
        await showDetails();
        const guest = await browser.newContext();
        assert.equal((await guest.request.get(base + '/news/' + await label('URL slug').inputValue())).status(), 404);
        record('A: Generate with evidence, preserve manual text on quota failure, save a private draft');

        await openPanel('AI Rewrite');
        await label('AI Provider').fill('Workspace fixture AI (#' + provider + ')');
        await label('AI Model').fill('invalid-fixture-model');
        await start('AI Rewrite');
        await visible(status.getByText(/Choose the configured model/));
        await label('AI Model').fill('workspace-fixture-model');
        await label('Rewrite instructions').fill('Use active voice.');
        await label('Headline').fill('Harbor board met in public');
        await start('AI Rewrite');
        await visible(result.getByText('Harbor board holds public meeting', { exact: true }));
        await shot('02-rewrite-comparison');
        await button('Dismiss Proposal').click();
        assert.equal(await label('Headline').inputValue(), 'Harbor board met in public');
        await start('AI Rewrite');
        await visible(result.getByText('Harbor board holds public meeting', { exact: true }));
        await apply();
        await label('Article Content').fill('<p>' + body + '</p>');
        await button('Save Draft').click();
        await visible(main.getByText(/Article revision saved/));
        assert.equal(await label('Headline').inputValue(), 'Harbor board holds public meeting');
        await openPanel('AI Rewrite');
        await label('Rewrite scope').selectOption('selection');
        await label('Article Content').evaluate((textarea) => {
            const start = textarea.value.indexOf('The harbor');
            textarea.focus();
            textarea.setSelectionRange(start, start + 'The harbor board met in public.'.length);
        });
        await start('AI Rewrite');
        await visible(result.getByText('The harbor board held a public meeting.', { exact: true }));
        await apply();
        assert.match(await label('Article Content').inputValue(), /held a public meeting/);
        await label('Article Content').fill('<p>' + body + '</p>');
        await label('Rewrite scope').selectOption('article');
        await start('AI Rewrite');
        await visible(result.getByRole('heading', { name: 'Compare original and proposed content' }));
        await button('Dismiss Proposal').click();
        record('B: Invalid model, headline/selection/full rewrite comparison, dismissal, apply, and saved revision');

        await openPanel('Translate');
        await label('Target language').fill('bn');
        await start('Translate');
        await visible(result.getByText('বন্দর বোর্ডের সভা', { exact: true }));
        await apply();
        await button('Save Draft').click();
        await page.waitForURL(/locale=bn$/);
        assert.equal(await label('Headline').inputValue(), 'বন্দর বোর্ডের সভা');
        await goto(editorPath + '?locale=en');
        assert.equal(await label('Headline').inputValue(), 'Harbor board holds public meeting');
        record('C: Reviewed and saved Bengali translation on the same article');

        await label('Article Content').fill('<p>' + body + ' The board spent 900 dollars.</p>');
        await start('Fact Check');
        await visible(result.getByText(/Unsupported literal.*900 dollars/));
        await result.getByText(/Unsupported literal.*900 dollars/).click();
        await visible(result.getByText(/unsupported number or date:900/));
        await label('Article Content').fill('<p>' + body + '</p>');
        await start('Fact Check');
        await visible(result.getByText(/Evidence match/).first());
        record('D: Fact Check exposed unsupported numbers, then checked the corrected edit against evidence');

        await openPanel('Generate Image');
        await label('Illustration prompt').fill('Abstract harbor at sunset');
        await label('Image alternative text').fill('Illustrated harbor and sun');
        await label('Image caption').fill('AI-generated illustration');
        await label('Aspect ratio').selectOption('3:2');
        await start('Generate Image');
        await visible(result.getByRole('img'));
        await result.getByRole('img').evaluate((image) => image.decode());
        await shot('03-private-illustration');
        await button('Regenerate Image').click();
        await visible(result.getByRole('img'));
        await button('Apply as Featured Image').click();
        const imageId = await label('Featured image').inputValue();
        await button('Save Draft').click();
        await visible(main.getByText(/Article revision saved/));
        await showDetails();
        assert.equal(await label('Featured image').inputValue(), imageId);
        await visible(main.getByText('AI-generated illustration', { exact: true }));
        record('E: Private fixture image preview, regeneration, featured selection, and saved revision');

        await goto('/admin/news-editor');
        await label('Headline').fill(heading);
        await label('Article Content').fill(body);
        await source('https://publisher.workspace.example.test/harbor', body);
        await start('Duplicate Check');
        await visible(result.getByRole('link', { name: 'Harbor board holds public meeting' }));
        record('G: Duplicate Check displayed the existing CMS record');

        await goto('/admin/news-editor');
        await label('Headline').fill('Council opens a community library');
        await showDetails();
        await label('Summary').fill('The council opened the community library on Saturday.');
        await label('Article Content').fill('<p>The council opened the community library on Saturday.</p>');
        await source('https://publisher.workspace.example.test/library', 'The council opened the community library on Saturday.');
        await label('Category').selectOption(String(fixture.category_id));
        await page.locator('.news-editor-toolbar [data-open-media-picker="featured_media_id"]').click();
        await visible(page.locator('#media-picker-modal.show'));
        assert.equal(await page.locator('#media-picker-modal').evaluate((modal) => Number(getComputedStyle(modal).zIndex) > Number(getComputedStyle(document.querySelector('.modal-backdrop')).zIndex)), true);
        await page.waitForFunction(() => document.activeElement === document.querySelector('#media-picker-modal .btn-close'));
        await page.keyboard.press('Escape');
        await page.locator('#media-picker-modal').waitFor({ state: 'hidden' });
        await page.waitForFunction(() => document.activeElement === document.querySelector('.news-editor-toolbar [data-open-media-picker="featured_media_id"]'));
        await label('Featured image').selectOption(String(fixture.media_id));
        await start('Auto Generate SEO & Meta');
        await visible(result.getByRole('heading', { name: /Compare original/ }));
        await apply();
        await main.getByText('Sharing metadata', { exact: true }).click();
        await label('Meta Title').fill('Community library opens');
        await label('Social title').fill('Community library opens');
        await label('Meta Description').fill('The council opened the new community library.');
        const slug = await label('URL slug').inputValue();
        await button('Save Draft').click();
        await page.waitForURL(/\/news-editor\/articles\/\d+\?locale=en$/);
        const manualArticle = Number(new URL(page.url()).pathname.split('/').at(-1));
        await openPanel('AI Rewrite');
        await start('SEO Optimize');
        await visible(result.getByRole('heading', { name: 'Compare original and proposed content' }));
        await visible(result.getByText('community library', { exact: true }).first());
        await button('Dismiss Proposal').click();
        await button('Submit for Editorial Review').click();
        await visible(main.getByText(/Editorial action completed: submit/));
        const editorial = main.getByRole('region', { name: 'Editorial workflow' });
        const editorialAction = async (action, text) => {
            await editorial.locator('[name=confirm]').check();
            if (text) await label('Review, approval or withdrawal notes').fill(text);
            await button(action).click();
        };
        await editorialAction('Verify', 'Checked source and human editorial claims.');
        await visible(main.getByText(/Editorial action completed: verify/));
        await editorialAction('Approve', 'Reviewed article, original source and image.');
        await visible(main.getByText(/Editorial action completed: approve/));
        const schedule = async (value) => {
            await label('Publication date').fill(value.slice(0, 10));
            await label('Publication time').fill(value.slice(11, 16));
            const timezone = label('Schedule timezone');
            if (!await timezone.isVisible()) await main.getByText('Schedule timezone', { exact: true }).first().click();
            await timezone.fill('Asia/Dhaka');
            await button('Schedule').click();
        };
        await schedule('2020-01-01T08:00');
        await visible(main.getByRole('alert').getByText('Choose a future date and time.'));
        const due = new Date(Date.now() + 10 * 60 * 1000);
        due.setUTCSeconds(0, 0);
        const dhaka = new Date(due.valueOf() + 6 * 3600000).toISOString().slice(0, 16);
        await schedule(dhaka);
        await visible(main.getByText(/Editorial action completed: schedule/));
        assert.equal((await guest.request.get(base + '/news/' + slug)).status(), 404);
        reset();
        await editorialAction('Cancel schedule');
        await visible(main.getByText(/Editorial action completed: cancel-schedule/));
        await goto('/admin/research/schedule');
        const scheduleForm = main.locator('form').filter({ hasText: 'Council opens a community library' });
        await scheduleForm.locator('[name=scheduled_at]').fill(dhaka);
        await scheduleForm.getByLabel('Confirm').check();
        await scheduleForm.getByRole('button', { name: 'Schedule Post' }).click();
        await visible(main.getByText('Post scheduled.', { exact: true }));
        const published = JSON.parse(execFileSync('php', ['tests/Browser/workspace-fixtures.php', 'schedule', String(manualArticle)], { encoding: 'utf8' }));
        assert.equal(new Date(published.scheduled_at).valueOf(), due.valueOf());
        assert.equal(published.status, 'published');
        assert.equal(published.events, 1);
        evidence.scheduler = published;
        const publishedPage = await guest.newPage();
        assert.equal((await publishedPage.goto(base + '/news/' + slug)).status(), 200);
        assert.match(await publishedPage.locator('meta[property="og:title"]').getAttribute('content'), /^Community library opens/);
        assert.equal(await publishedPage.locator('meta[name="description"]').getAttribute('content'), 'The council opened the new community library.');
        await publishedPage.close();
        record('F/H: SEO suggestion, human review, past-time rejection, UTC scheduling, cancellation, and one publication event');

        await goto('/admin/settings/footer/follow-us');
        const addProfile = async (destination, profileLabel, order, platform = 'x') => {
            await label('Platform and icon').selectOption(platform);
            await label('Public profile URL').fill(destination);
            await label('Accessible label').fill(profileLabel);
            await label('Display order').fill(String(order));
            await button('Add Profile').click();
            await visible(main.getByText('Navigation item saved.'));
        };
        const profileUrl = 'https://x.com/WorkspaceFixture';
        await addProfile(profileUrl, 'Follow Workspace Fixture', 3);
        const reader = await guest.newPage();
        await reader.goto(base + '/');
        const publicProfile = () => reader.getByRole('link', { name: 'Follow Workspace Fixture' });
        assert.equal(await publicProfile().getAttribute('href'), profileUrl);
        await reader.context().route('https://x.com/**', (route) => route.fulfill({ contentType: 'text/html', body: '<h1>Intercepted fixture destination</h1>' }));
        const popupPromise = reader.waitForEvent('popup');
        await publicProfile().click();
        const popup = await popupPromise;
        await popup.waitForLoadState();
        assert.equal(popup.url(), profileUrl);
        await popup.close();
        await reader.screenshot({ path: out + '/04-public-footer.png', fullPage: true });
        evidence.screenshots.push('04-public-footer.png');
        record('I: Follow Us icon used the configured URL on actual click');

        await goto('/admin/social/settings');
        await label('Enable automatic social distribution').uncheck();
        await label('Apply these settings and limits').check();
        await button('Save distribution settings').click();
        await visible(main.getByText(/Social distribution settings saved/));
        await reader.reload();
        await visible(publicProfile());
        await goto('/admin/social');
        await main.locator('details').filter({ hasText: 'Fixture social account' }).locator('summary').click();
        await label('Confirm disconnect locally').check();
        await button('Disconnect locally').click();
        await visible(main.getByText(/Destination updated/));
        await reader.reload();
        await visible(publicProfile());
        record('J/K: Master switch off and local publishing-account disconnect left the footer icon live');

        await goto('/admin/settings/footer/follow-us');
        await addProfile('https://x.com/WorkspaceFixtureTwo', 'Follow Second Fixture', 10);
        const fixtureRow = main.locator('.admin-list-row').filter({ hasText: 'Follow Workspace Fixture' });
        await fixtureRow.getByRole('link', { name: 'Edit' }).click();
        await label('Display order').fill('15');
        await button('Save Profile').click();
        await visible(main.getByText('Navigation item saved.'));
        await reader.reload();
        const order = await reader.locator('.footer-social-profiles a').evaluateAll((links) => links.map((a) => a.getAttribute('aria-label')));
        assert.ok(order.indexOf('Follow Second Fixture') < order.indexOf('Follow Workspace Fixture'));
        await fixtureRow.getByRole('link', { name: 'Edit' }).click();
        await label('Enabled').uncheck();
        await button('Save Profile').click();
        await visible(main.getByText('Navigation item saved.'));
        await reader.reload();
        assert.equal(await publicProfile().count(), 0);
        for (const row of await main.locator('.admin-list-row').all()) {
            await row.getByLabel('Confirm deletion').check();
            await row.getByRole('button', { name: 'Delete' }).click();
            await visible(main.getByText('Navigation item deleted.'));
            break;
        }
        const remaining = main.locator('.admin-list-row').first();
        await remaining.getByLabel('Confirm deletion').check();
        await remaining.getByRole('button', { name: 'Delete' }).click();
        await visible(main.getByText('No public profiles configured.'));
        await reader.reload();
        assert.equal(await reader.locator('.footer-social-profiles a').count(), 0);
        record('L: Profile edit, reorder, disable and deletion reached the public footer');

        await goto('/admin/settings/footer');
        await button('Add reference footer links').click();
        await goto('/admin/settings/footer/follow-us');
        const platforms = [
            ['facebook', 'https://www.facebook.com/WorkspaceFixture', 'Facebook'],
            ['instagram', 'https://www.instagram.com/WorkspaceFixture', 'Instagram'],
            ['x', 'https://x.com/WorkspaceFixture', 'X'],
            ['youtube', 'https://www.youtube.com/@WorkspaceFixture', 'YouTube'],
            ['linkedin', 'https://www.linkedin.com/company/workspace-fixture', 'LinkedIn'],
            ['telegram', 'https://t.me/WorkspaceFixture', 'Telegram'],
            ['github', 'https://github.com/WorkspaceFixture', 'GitHub'],
        ];
        for (const [index, [platform, destination, name]] of platforms.entries()) {
            await addProfile(destination, name, index + 1, platform);
        }
        await reader.reload();
        const follow = reader.getByRole('navigation', { name: 'Follow Us' });
        const tiles = await follow.locator('a').evaluateAll((links) => links.map((link) => ({
            label: link.getAttribute('aria-label'), svg: Boolean(link.querySelector('svg')), y: link.offsetTop, width: link.offsetWidth,
        })));
        assert.deepEqual(tiles.map(({ label }) => label), [...platforms.map(([, , name]) => name), 'RSS Feed']);
        assert.ok(tiles.every(({ svg, width }) => svg && width === 50));
        assert.equal(new Set(tiles.slice(0, 7).map(({ y }) => y)).size, 1);
        assert.ok(tiles[7].y > tiles[6].y);
        const feed = await follow.getByRole('link', { name: 'RSS Feed' }).getAttribute('href');
        assert.equal((await reader.request.get(feed)).status(), 200);
        await reader.locator('.footer-follow').screenshot({ path: out + '/08-reference-footer.png' });
        evidence.screenshots.push('08-reference-footer.png');
        record('Reference layout: editor section order, toolbar undo/redo and eight outlined Follow Us tiles');

        const modules = ['Statistics', 'Reports', 'Analyze Report', 'AI & News Room', 'All Post', 'Research Room', 'AI Config',
            'Social Share Config', 'SEO & AI', 'Access & Permissions', 'Password Security', 'Company Name', 'Footer',
            'Logo', 'Legal Pages', 'Global Language', 'Help'];
        await goto('/admin');
        const nav = page.getByRole('navigation', { name: 'Administrative sections' });
        for (const summary of await nav.locator('details > summary').all()) {
            if (!await summary.evaluate((item) => item.parentElement.open)) {
                await summary.focus();
                await page.keyboard.press('Enter');
            }
        }
        for (const module of modules) {
            const href = await nav.getByRole('link', { name: module, exact: true }).getAttribute('href');
            assert.equal((await page.request.get(href)).status(), 200, module);
        }
        await shot('05-dashboard');
        for (const width of [320, 360, 390, 480, 576, 768, 1024, 1440, 1920, 2560]) {
            await page.setViewportSize({ width, height: 900 });
            for (const path of ['/admin/news-editor', '/admin/settings/footer/follow-us', '/admin']) {
                await goto(path);
                const geometry = await page.evaluate(() => ({ viewport: innerWidth, document: document.documentElement.scrollWidth,
                    timing: Math.round(performance.getEntriesByType('navigation')[0]?.responseStart || 0) }));
                evidence.geometry.push({ path, ...geometry });
                assert.ok(geometry.document <= width + 1, path + ' width ' + width);
            }
        }
        await page.setViewportSize({ width: 320, height: 900 });
        await goto('/admin/news-editor');
        await shot('06-editor-320');
        if (process.env.AXE_MODULE) {
            for (const path of ['/admin/news-editor', '/admin/settings/footer/follow-us', '/admin']) {
                await goto(path);
                await page.evaluate(fs.readFileSync(process.env.AXE_MODULE, 'utf8'));
                const findings = await page.evaluate(() => axe.run().then((outcome) => ({
                    violations: outcome.violations.map(({ id, impact }) => ({ id, impact })),
                    incomplete: outcome.incomplete.map(({ id }) => id),
                })));
                evidence.accessibility.push({ path, ...findings });
            }
        }
        await reader.goto(base + '/admin/login');
        const guestToken = await reader.locator('input[name="_token"]').inputValue();
        const guestResponse = await guest.request.post(base + '/admin/news-editor/operations/rewrite', {
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': guestToken }, data: {},
        });
        assert.equal(guestResponse.status(), 401);
        const noCsrf = await page.request.post(base + '/admin/news-editor/operations/rewrite', { headers: { Accept: 'application/json' }, data: {} });
        assert.equal(noCsrf.status(), 419);
        assert.ok(await csrf());
        execFileSync('php', ['tests/Browser/workspace-fixtures.php', 'queue-on']);
        await goto(editorPath + '?locale=en');
        await openPanel('AI Rewrite');
        await start('AI Rewrite');
        await visible(button('Cancel Queued Operation'));
        await button('Cancel Queued Operation').click();
        await visible(status.getByText('Queued operation cancelled.'));
        record('AI queue: browser cancellation changed the persisted state before worker execution');
        assert.deepEqual(evidence.errors, []);
        record('M: Retained admin routes, keyboard group controls, responsive geometry, modal stacking, guest and CSRF checks');
        evidence.integrity = JSON.parse(execFileSync('php', ['tests/Browser/workspace-fixtures.php', 'integrity'], { encoding: 'utf8' }));
    } catch (error) {
        for (const ctx of browser.contexts()) {
            for (const page of ctx.pages().filter((tab) => tab.url().startsWith(base + '/admin'))) {
                evidence.failure = { url: page.url(), status: await page.locator('[data-editor-status]').textContent({ timeout: 300 }).catch(() => ''), alerts: await page.getByRole('alert').allTextContents() };
                await page.screenshot({ path: out + '/failure.png', fullPage: true }).catch(() => {});
            }
        }
        throw error;
    } finally {
        await browser.close();
        fs.writeFileSync(out + '/workflows.json', JSON.stringify(evidence, null, 2));
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
