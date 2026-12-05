(() => {
    'use strict';

    const tools = document.querySelector('[data-news-editor]');
    const form = document.getElementById('news-editor-form');
    if (!tools || !form) return;

    const config = JSON.parse(tools.querySelector('[data-editor-config]')?.content.textContent || '{}');
    const result = tools.querySelector('[data-editor-result]');
    const status = tools.querySelector('[data-editor-status]');
    const actions = [...tools.querySelectorAll('[data-editor-action]:not([disabled])')];
    const field = (name) => form.elements.namedItem(name);
    const element = (id) => document.getElementById('editor-' + id);
    const value = (id) => element(id)?.value.trim() || '';
    const nameFor = (provider) => provider.name + ' (#' + provider.id + ')';
    const researchName = (run) => run.topic + ' (#' + run.id + ')';
    const selectedResearch = () => config.research.find((run) => researchName(run) === value('research'));
    const isLocal = (operation) => ['auto_meta', 'fact_check', 'duplicates'].includes(operation);
    const escaped = (text) => text.replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
    const paragraphs = (text) => text.trim() ? text.trim().split(/\r?\n\s*\r?\n/).map((paragraph) =>
        '<p>' + escaped(paragraph).replace(/\r?\n/g, '<br>') + '</p>').join('\n') : '';
    let providerChosen = false;
    let selectedProvider = null;
    let pending = null;
    let lastRequest = null;
    let pollTimer = null;

    function add(parent, tag, text, className) {
        const node = document.createElement(tag);
        if (text != null) node.textContent = text;
        if (className) node.className = className;
        parent.append(node);
        return node;
    }

    function button(parent, label, action) {
        const node = add(parent, 'button', label, 'btn btn-outline-dark me-2 mb-2');
        node.type = 'button';
        node.addEventListener('click', action);
        return node;
    }

    function link(parent, label, url, external = false) {
        const destination = new URL(url, window.location.origin);
        if (external ? destination.protocol !== 'https:' : destination.origin !== window.location.origin) return;
        const node = add(parent, 'a', label);
        node.href = destination.href;
        if (external) {
            node.target = '_blank';
            node.rel = 'noopener noreferrer';
        }
    }

    function busy(state) {
        for (const action of actions) action.disabled = state;
        tools.dataset.busy = String(state);
        result.setAttribute('aria-busy', String(state));
    }

    function setProvider(provider) {
        if (selectedProvider === provider) return;
        selectedProvider = provider;
        const model = element('model');
        const choices = document.getElementById('editor-models');
        choices.replaceChildren();
        if (provider) {
            add(choices, 'option').value = provider.model;
            model.value = provider.model;
        } else {
            model.value = '';
        }
    }

    function defaultProvider(operation) {
        const choice = config.defaults?.[operation];
        return config.providers?.find((provider) => provider.id === choice?.id && provider.model === choice?.model);
    }

    const panelToggles = [...tools.querySelectorAll('[data-editor-panel]')];
    for (const toggle of panelToggles) {
        toggle.addEventListener('click', () => {
            const target = document.getElementById(toggle.dataset.editorPanel);
            const opening = target.hidden;
            const group = toggle.closest('.news-editor-tools');
            if (group) {
                for (const other of group.querySelectorAll('[data-editor-panel]')) {
                    document.getElementById(other.dataset.editorPanel).hidden = true;
                    other.setAttribute('aria-expanded', 'false');
                }
            }
            target.hidden = !opening;
            toggle.setAttribute('aria-expanded', String(opening));
        });
    }
    for (const control of tools.querySelectorAll('[data-editor-focus]')) {
        control.addEventListener('click', () => document.getElementById(control.dataset.editorFocus).focus());
    }
    tools.querySelector('[data-editor-locale]')?.addEventListener('change', (event) => {
        const destination = event.currentTarget.selectedOptions[0]?.dataset.url;
        if (destination) window.location.assign(destination);
    });

    if (element('provider')) {
        element('provider').addEventListener('input', () => {
            providerChosen = Boolean(value('provider'));
            setProvider(config.providers.find((provider) => nameFor(provider) === value('provider')));
        });
        const initial = defaultProvider(tools.dataset.article ? 'rewrite' : 'draft');
        if (initial) {
            element('provider').value = nameFor(initial);
            setProvider(initial);
        }
    }

    function renderEvidence() {
        const target = tools.querySelector('[data-editor-evidence]');
        target.replaceChildren();
        if (!value('research')) return;
        const research = selectedResearch();
        if (!research) {
            add(target, 'p', 'Choose a reviewed research entry from the suggestions.', 'text-danger');
            return;
        }
        if (research.locale !== field('locale').value) {
            add(target, 'p', 'Choose research in the article language.', 'text-danger');
            return;
        }
        for (const evidence of research.evidence) {
            const row = add(target, 'div', null, 'border rounded p-2 mb-2 text-break');
            const label = add(row, 'label', null, 'form-check');
            const input = add(label, 'input', null, 'form-check-input');
            input.type = 'checkbox';
            input.value = evidence.id;
            input.dataset.editorEvidenceChoice = '';
            add(label, 'span', evidence.headline);
            add(row, 'p', [evidence.publisher, evidence.published && 'Published ' + evidence.published, 'Retrieved ' + evidence.retrieved].filter(Boolean).join(' · '), 'small mb-1');
            add(row, 'p', [evidence.fixture ? 'Isolated fixture' : 'Recorded human assessment', evidence.ownership && 'Publisher group ' + evidence.ownership, ...(evidence.flags || [])].filter(Boolean).join(' / '), 'small mb-1');
            add(row, 'p', evidence.excerpt, 'small mb-1');
            link(row, 'Original source', evidence.url, true);
        }
    }

    if (element('research')?.dataset.refreshUrl) {
        element('research').addEventListener('input', renderEvidence);
        field('locale').addEventListener('change', renderEvidence);
        tools.querySelector('[data-refresh-evidence]').addEventListener('click', async (event) => {
            const control = event.currentTarget;
            const select = element('research');
            const previous = select.value;
            const checked = new Set([...tools.querySelectorAll('[data-editor-evidence-choice]:checked')].map((input) => input.value));
            control.disabled = true;
            try {
                const updated = await request(select.dataset.refreshUrl);
                config.research = updated.research;
                const choices = document.getElementById('editor-research-options');
                choices.replaceChildren();
                for (const research of config.research) {
                    const option = add(choices, 'option');
                    option.value = researchName(research);
                    option.label = research.locale;
                }
                select.value = config.research.some((research) => researchName(research) === previous) ? previous : '';
                renderEvidence();
                for (const input of tools.querySelectorAll('[data-editor-evidence-choice]')) input.checked = checked.has(input.value);
                status.textContent = 'Reviewed evidence refreshed.';
            } catch (error) {
                status.textContent = error.message;
            } finally {
                control.disabled = false;
            }
        });
    }

    tools.querySelector('[data-editor-retrieval]')?.addEventListener('submit', (event) => {
        const count = event.currentTarget.querySelectorAll('[name="source_ids[]"]:checked').length;
        if (count < 1 || count > 4) {
            event.preventDefault();
            status.textContent = 'Select one to four approved feeds.';
        }
    });

    function articleInput() {
        const data = {};
        for (const key of ['revision_id', 'locale', 'headline', 'summary', 'body', 'event_date', 'category_id', 'content_type']) {
            data[key] = field(key)?.value || null;
        }
        data.article_id = tools.dataset.article || null;
        data.content_type ??= 'news';
        const sources = {};
        for (const [name, value] of new FormData(form)) {
            const match = name.match(/^sources\[(\d+)]\[(url|publisher_name|retrieved_at|evidence_excerpt)]$/);
            if (match) (sources[match[1]] ??= {})[match[2]] = value;
        }
        data.sources = Object.values(sources).filter((source) => Object.values(source).some(Boolean));
        return data;
    }

    function prepareDirectSource(operation) {
        const directUrl = value('source-url');
        if (!directUrl) return true;
        const reviewed = selectedResearch();
        if (operation === 'draft' && reviewed?.evidence.some((record) =>
            record.url === directUrl && tools.querySelector('[data-editor-evidence-choice][value="' + record.id + '"]')?.checked)) return true;

        const details = element('article-details');
        const inputs = () => [...form.querySelectorAll('[data-repeat-list="sources"] input[type="url"]')];
        if (inputs().some((input) => input.value.trim() === directUrl)) return true;
        details.open = true;
        let urlField = inputs().find((input) => !input.value.trim());
        if (!urlField) {
            form.querySelector('[data-repeat-add="sources"]').click();
            urlField = inputs().find((input) => !input.value.trim());
        }
        if (!urlField) {
            status.textContent = 'The source list is full. Remove an entry before adding this URL.';
            return false;
        }
        urlField.value = directUrl;
        urlField.closest('[data-repeat-row]').querySelector('input[name$="[publisher_name]"]').focus();
        status.textContent = 'Add the publisher, review time and evidence for the source URL.';
        return false;
    }
    form.addEventListener('submit', (event) => {
        if (!prepareDirectSource('save')) event.preventDefault();
    }, { capture: true });

    function build(operation) {
        const input = articleInput();
        const body = field('body');
        const selection = { start: body.selectionStart, end: body.selectionEnd };
        if (isLocal(operation)) return { input, selection };

        if (!element('ai-consent')?.checked) throw new Error('Authorize this AI operation before continuing.');
        input.confirm = 'yes';

        if (operation === 'image') {
            return { selection, input: {
                article_id: input.article_id, revision_id: input.revision_id, locale: input.locale, confirm: input.confirm,
                provider_id: value('image-provider'), image_model: value('image-model'), ratio: value('ratio'),
                image_prompt: value('image-prompt'), alt_text: value('image-alt'), caption: value('image-caption'),
            } };
        }

        const choice = !providerChosen && defaultProvider(operation);
        if (choice) {
            element('provider').value = nameFor(choice);
            setProvider(choice);
        }
        if (!selectedProvider || !value('model')) throw new Error('Select a verified provider and its configured model.');
        input.provider_id = selectedProvider.id;
        input.model = value('model');

        if (operation === 'draft') {
            input.topic = value('topic');
            input.custom_prompt = value('prompt');
            input.length = value('length');
            const research = selectedResearch();
            if (value('research') && (!research || research.locale !== input.locale)) {
                throw new Error('Choose reviewed research in the article language or clear Resource From.');
            }
            input.research_id = research?.id ?? null;
            input.evidence_ids = [...tools.querySelectorAll('[data-editor-evidence-choice]:checked')].map((item) => item.value);
            for (const key of ['headline', 'body', 'summary', 'event_date']) delete input[key];
        } else {
            input.scope = operation === 'rewrite' ? value('scope') : 'article';
            input.instruction = operation === 'seo_optimize' ? value('seo-instruction') : value('instruction');
            if (operation === 'translate') input.target_locale = value('language');
            if (input.scope === 'selection') input.selection = body.value.slice(selection.start, selection.end);
            delete input.sources;
        }
        return { input, selection };
    }

    async function request(url, payload) {
        const headers = { Accept: 'application/json' };
        const options = { headers, credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(115000) };
        if (payload !== undefined) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
            options.method = 'POST';
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(url, options);
        const data = await response.json().catch(() => ({}));
        if (!response.ok || response.redirected) {
            throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message ||
                (response.redirected ? 'Your session may have expired. Keep this page open while you sign in again.' : 'The request failed (' + response.status + ').'));
        }
        return data;
    }

    function display(title) {
        result.replaceChildren();
        result.hidden = false;
        add(result, 'h3', title, 'h6');
        result.focus();
        return result;
    }

    function dismiss() {
        result.hidden = true;
        result.replaceChildren();
        status.textContent = 'Result dismissed.';
    }

    function proposal(fields, operation, data, baseline, selection) {
        const target = display('Compare original and proposed content');
        if (data.result?.simulated) add(target, 'p', 'Isolated fixture result.', 'small');
        if (operation === 'translate') {
            add(target, 'p', 'Target language: ' + data.target_locale + '. Review names, dates, meaning and certainty before saving.');
        }
        if (data.existing_translation) {
            const previous = add(target, 'details', null, 'border rounded p-2 mb-2');
            add(previous, 'summary', 'Existing target-language working copy');
            add(previous, 'p', data.existing_translation.headline);
            add(previous, 'p', data.existing_translation.summary);
            add(previous, 'div', data.existing_translation.body, 'editor-comparison');
        }
        const changes = [];
        for (const [name, text] of Object.entries(fields)) {
            const control = field(name);
            if (name !== 'selection' && !control) continue;
            if (name === 'slug' && tools.dataset.published === '1') continue;
            const original = name === 'selection' ? baseline.body.slice(selection.start, selection.end) : control.value;
            const group = add(target, 'section', null, 'border rounded p-2 mb-2');
            const title = name.replaceAll('_', ' ');
            add(group, 'h4', title[0].toUpperCase() + title.slice(1), 'h6');
            add(group, 'p', 'Original', 'small fw-bold mb-1');
            add(group, 'div', original || 'Empty', 'editor-comparison mb-2');
            add(group, 'p', 'Proposed', 'small fw-bold mb-1');
            add(group, 'div', text, 'editor-comparison');
            changes.push({ name, text, original });
        }
        let replaceTranslation;
        if (data.existing_translation) {
            const confirmation = add(target, 'label', null, 'form-check my-2');
            replaceTranslation = add(confirmation, 'input', null, 'form-check-input');
            replaceTranslation.type = 'checkbox';
            add(confirmation, 'span', 'Apply this proposal over the existing translation in a new working revision.');
        }
        button(target, 'Apply to Editor', () => {
            if (field('locale').value !== baseline.locale || ['headline', 'summary', 'body'].some((name) => field(name).value !== baseline[name])) {
                status.textContent = 'Article text changed while the proposal was running. Generate a new proposal for the current text.';
                return;
            }
            for (const change of changes) {
                if (change.name !== 'selection' && field(change.name).value !== change.original) {
                    status.textContent = 'A proposal field changed during review. Generate a new proposal for the current values.';
                    return;
                }
            }
            if (operation === 'translate') {
                if (replaceTranslation && !replaceTranslation.checked) {
                    status.textContent = 'Confirm replacing the translation in a new working revision first.';
                    return;
                }
                field('locale').value = data.target_locale;
                for (const name of ['slug', 'seo_title', 'seo_description', 'canonical_url', 'focus_keyword', 'og_title', 'og_description', 'og_image_media_id']) {
                    field(name).value = data.existing_translation?.[name] ?? '';
                }
                const indexing = form.querySelector('input[type="checkbox"][name="robots_index"]');
                if (indexing) indexing.checked = data.existing_translation?.robots_index ?? false;
            }
            for (const change of changes) {
                if (change.name === 'selection') {
                    field('body').setRangeText(escaped(change.text), selection.start, selection.end);
                } else {
                    field(change.name).value = change.name === 'body' ? paragraphs(change.text) : change.text;
                }
            }
            if (data.run_id) field('editor_ai_run_id').value = data.run_id;
            field('body').dispatchEvent(new Event('input'));
            dismiss();
            status.textContent = 'Applied to the editor. Save Draft to create a new working revision' +
                (operation === 'translate' ? ' in ' + data.target_locale : '') + '.';
            field(changes[0]?.name === 'selection' ? 'body' : changes[0]?.name)?.focus();
        });
        button(target, 'Dismiss Proposal', dismiss);
    }

    function showLocal(operation, data, baseline, selection) {
        if (data.proposal) return proposal(data.proposal, operation, data, baseline, selection);
        if (operation === 'duplicates') {
            const target = display('Potential duplicates');
            if (!data.matches.length) add(target, 'p', 'No match in the indexed article comparison. Review related coverage before publication.');
            const list = add(target, 'ul');
            for (const match of data.matches) {
                const row = add(list, 'li', null, 'mb-2 text-break');
                link(row, match.headline, match.url);
                add(row, 'div', match.locale + ' · ' + match.classification.replaceAll('_', ' ') + ' · ' +
                    match.reasons.join(', ').replaceAll('_', ' ') + ' · Headline score ' + match.headline_similarity + ' · Body score ' + match.body_similarity, 'small');
            }
            return;
        }
        const target = display('Fact Check');
        add(target, 'p', data.limitations || 'Bounded claim report. A human editor must assess the original sources.', 'small');
        add(target, 'p', 'A matching excerpt is advisory. Hosts and repeated excerpts cannot establish publisher independence.', 'small');
        if (data.assessment_url) link(target, 'Open saved revision assessment', data.assessment_url);
        if (!data.claims.length) add(target, 'p', 'No material text to analyze.');
        const sources = Object.fromEntries(data.sources.map((source) => [source.reference, source]));
        for (const claim of data.claims) {
            const row = add(target, 'details', null, 'border rounded p-2 mb-2');
            const assessment = claim.human_assessment;
            const stale = claim.evidence_references.length > 0 && claim.evidence_references.every((key) => sources[key]?.stale);
            const label = assessment?.decision === 'contradicted' ? 'Disputed by editorial assessment' :
                stale ? 'Stale supporting evidence' : assessment?.decision === 'supported' ? 'Supported in recorded editorial assessment' :
                claim.decision === 'supported_advisory' ? 'Evidence match' : claim.decision === 'blocked' ? 'Unsupported literal or attribution' :
                data.sources.length ? 'Unverified' : 'Insufficient evidence';
            add(row, 'summary', label + ' · ' + claim.text, 'text-break');
            for (const key of claim.evidence_references) {
                const source = sources[key];
                const evidence = add(row, 'p', null, 'small mb-1');
                link(evidence, key + ' ' + (source.publisher_name || source.host), source.url, true);
                if (source.stale) add(evidence, 'strong', ' Evidence retrieval is older than 30 days.');
                add(evidence, 'span', ' · ' + source.evidence_excerpt);
            }
            if (assessment?.notes) add(row, 'p', assessment.notes, 'small');
            if (assessment?.decision === 'contradicted' && assessment.quote) {
                add(row, 'blockquote', assessment.quote, 'small mb-1');
                const contrary = sources[assessment.source_reference];
                if (contrary) link(row, 'Contradictory evidence', contrary.url, true);
            }
            if (claim.issues.length) add(row, 'p', claim.issues.join(', ').replaceAll('_', ' '), 'small mb-1');
        }
    }

    async function showRun(data, operation, baseline, selection) {
        pending = data;
        if (data.status === 'queued' || data.status === 'processing') {
            status.textContent = data.status === 'queued' ? 'Queued for an AI worker.' : 'Provider operation in progress…';
            if (data.status === 'queued') {
                const target = display('Queued operation');
                button(target, 'Cancel Queued Operation', async (event) => {
                    const control = event.currentTarget;
                    control.disabled = true;
                    try {
                        const cancelled = await request(data.cancel_url, {});
                        clearTimeout(pollTimer);
                        await showRun(cancelled, operation, baseline, selection);
                    } catch (error) {
                        status.textContent = error.message;
                        control.disabled = false;
                    }
                });
            } else {
                result.hidden = true;
            }
            pollTimer = setTimeout(async () => {
                try {
                    const updated = await request(data.status_url);
                    if (pending?.run_id === data.run_id) await showRun(updated, operation, baseline, selection);
                } catch (error) {
                    failure(error);
                }
            }, 1500);
            return;
        }
        pending = null;
        lastRequest = null;
        busy(false);
        status.textContent = data.status === 'failed' ? (data.error || 'The AI operation failed.') :
            data.status === 'cancelled' ? 'Queued operation cancelled.' : 'Operation completed. Review the result before applying.';
        if (data.status !== 'completed') {
            result.hidden = true;
            return;
        }
        if (data.result?.proposal) return proposal(data.result.proposal, operation, data, baseline, selection);
        if (operation === 'draft') {
            const target = display(data.result?.headline || 'Generation result');
            add(target, 'p', data.result?.summary, 'text-break');
            add(target, 'div', data.result?.article_body || data.result?.editorial_notes, 'editor-comparison mb-3');
            if (data.result?.simulated) add(target, 'p', 'Isolated fixture. Unverified draft material.', 'small');
            if (data.result?.result_status !== 'draft') return;
            button(target, 'Save Generated Draft', async (event) => {
                const control = event.currentTarget;
                control.disabled = true;
                try {
                    const saved = await request(data.save_url, {});
                    window.location.assign(saved.editor_url);
                } catch (error) {
                    status.textContent = error.message;
                    control.disabled = false;
                }
            });
        }
        if (operation === 'image' && data.result?.preview_url) {
            const target = display('Private AI illustration');
            const image = add(target, 'img', null, 'img-fluid rounded d-block mb-2 editor-image-preview');
            image.alt = data.result.alt_text;
            image.src = data.result.preview_url;
            add(target, 'p', data.result.caption);
            const media = add(target, 'p');
            link(media, 'View in Media Library', data.result.media_url);
            button(target, 'Apply as Featured Image', () => {
                const select = field('featured_media_id');
                const id = String(data.result.media_id);
                if (![...select.options].some((option) => option.value === id)) {
                    add(select, 'option', '#' + id + ' · ' + data.result.alt_text + ' (private)').value = id;
                }
                select.value = id;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                status.textContent = 'Private illustration selected. Save Draft to persist it.';
                element('article-details').open = true;
                select.focus();
            });
            button(target, 'Regenerate Image', () => run('image'));
        }
    }

    function failure(error) {
        pending = null;
        busy(false);
        result.hidden = true;
        status.textContent = ['TimeoutError', 'AbortError', 'TypeError'].includes(error.name)
            ? 'The request ended without a response. Retry the same inputs to recover its status.'
            : error.message;
    }

    async function run(operation) {
        if (tools.dataset.busy === 'true') return;
        if (['draft', 'fact_check'].includes(operation) && !prepareDirectSource(operation)) return;
        if (!isLocal(operation) && element('ai-consent') && !element('ai-consent').checked) {
            element('consent-panel').hidden = false;
            element('ai-consent').focus();
            status.textContent = 'Authorize this AI operation before continuing.';
            return;
        }
        try {
            const baseline = { locale: field('locale').value, headline: field('headline').value, summary: field('summary').value, body: field('body').value };
            const { input, selection } = build(operation);
            if (!isLocal(operation)) {
                const fingerprint = operation + JSON.stringify(input);
                if (lastRequest?.fingerprint !== fingerprint) lastRequest = { fingerprint, token: crypto.randomUUID() };
                input.request_token = lastRequest.token;
            }
            busy(true);
            status.textContent = isLocal(operation) ? 'Checking current article…' : 'Submitting AI operation…';
            result.hidden = true;
            const data = await request(tools.dataset.operationUrl.replace('__operation__', operation), input);
            if (isLocal(operation)) {
                busy(false);
                status.textContent = 'Review the result.';
                showLocal(operation, data, baseline, selection);
            } else {
                await showRun(data, operation, baseline, selection);
            }
        } catch (error) {
            failure(error);
        }
    }

    function wordCount() {
        const text = field('body').value.replace(/<[^>]*>/g, ' ').replace(/&(?:[a-z]+|#\d+);/gi, ' ');
        const words = text.match(/[\p{L}\p{M}\p{N}]+(?:['’][\p{L}\p{M}\p{N}]+)*/gu) || [];
        tools.querySelector('[data-news-word-count]').textContent = 'Word count: ' + words.length;
    }

    const body = field('body');
    const historyControls = [...tools.querySelectorAll('[data-editor-history]')];
    const snapshots = [{ text: body.value, start: body.selectionStart, end: body.selectionEnd }];
    let snapshotIndex = 0;
    const snapshot = () => ({ text: body.value, start: body.selectionStart, end: body.selectionEnd });
    function updateHistoryControls() {
        for (const control of historyControls) {
            const next = snapshotIndex + Number(control.dataset.editorHistory);
            control.disabled = next < 0 || next >= snapshots.length;
        }
    }
    body.addEventListener('beforeinput', () => {
        if (snapshots[snapshotIndex].text === body.value) snapshots[snapshotIndex] = snapshot();
    });
    body.addEventListener('input', () => {
        if (snapshots[snapshotIndex].text !== body.value) {
            snapshots.splice(snapshotIndex + 1);
            snapshots.push(snapshot());
            if (snapshots.length > 30) snapshots.shift();
            snapshotIndex = snapshots.length - 1;
        }
        updateHistoryControls();
        wordCount();
    });
    for (const control of historyControls) {
        control.addEventListener('click', () => {
            const index = snapshotIndex + Number(control.dataset.editorHistory);
            if (!snapshots[index]) return;
            snapshotIndex = index;
            const step = snapshots[index];
            body.value = step.text;
            body.setSelectionRange(step.start, step.end);
            body.focus();
            body.dispatchEvent(new Event('input'));
        });
    }
    for (const control of tools.querySelectorAll('[data-editor-format]')) {
        control.addEventListener('click', () => {
            const { start, end } = snapshot();
            const text = body.value.slice(start, end) || 'Text';
            const tag = control.dataset.editorFormat;
            const markup = tag === 'a' ? '<a href="https://">' + text + '</a>' :
                tag === 'ul' || tag === 'ol' ? '<' + tag + '><li>' + text + '</li></' + tag + '>' :
                '<' + tag + '>' + text + '</' + tag + '>';
            if (body.value.length - (end - start) + markup.length > body.maxLength) return;
            snapshots[snapshotIndex] = snapshot();
            body.setRangeText(markup, start, end, 'select');
            body.focus();
            body.dispatchEvent(new Event('input'));
        });
    }
    wordCount();
    for (const action of actions) action.addEventListener('click', () => run(action.dataset.editorAction));
})();
