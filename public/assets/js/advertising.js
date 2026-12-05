(() => {
    const nonce = document.currentScript?.nonce;
    const initializedUnits = new Set();
    const initializing = new WeakSet();
    let provider;
    const desktop = matchMedia('(width >= 1024px)');
    const tablet = matchMedia('(width >= 768px)');
    const rails = matchMedia('(width >= 1440px)');
    const inventory = [...document.querySelectorAll('[data-ad-slot]')].map(slot => ({
        slot,
        sidebar: slot.matches('.ad-slot-left_sidebar_banner, .ad-slot-right_sidebar_banner'),
        templates: [...slot.querySelectorAll('template[data-ad-template]')],
        mounted: null,
        consentRevoked: false,
        expired: false,
    }));

    function hasConsent() {
        return window.newsAdSenseConsent?.isGranted?.() === true;
    }

    function unitKey(unit) {
        return unit.dataset.adClient + ':' + unit.dataset.adSlot;
    }

    function providerScript(unit) {
        const fixture = unit.hasAttribute('data-google-fixture');
        const publisher = unit.dataset.adClient;
        const expected = fixture ? location.origin + '/__adsense_fixture.js'
            : 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + publisher;
        if (new URL(unit.dataset.googleScript, location.origin).href !== expected
            || !/^ca-pub-\d{16}$/.test(publisher) || !/^\d{1,20}$/.test(unit.dataset.adSlot)
            || (provider && provider.url !== expected)) {
            return Promise.resolve(false);
        }
        if (!provider) {
            provider = {url: expected, loaded: new Promise(resolve => {
                const script = document.createElement('script');
                script.async = true;
                script.crossOrigin = 'anonymous';
                if (nonce) script.nonce = nonce;
                const timer = setTimeout(() => { script.remove(); resolve(false); }, 8000);
                script.addEventListener('load', () => { clearTimeout(timer); resolve(true); }, {once: true});
                script.addEventListener('error', () => { clearTimeout(timer); script.remove(); resolve(false); }, {once: true});
                script.src = expected;
                document.head.append(script);
            })};
        }
        return provider.loaded;
    }

    async function initialize(unit, slot) {
        if (initializing.has(unit) || unit.dataset.googleInitialized) return;
        if (!hasConsent()) {
            unit.remove();
            return;
        }
        const key = unitKey(unit);
        if (initializedUnits.has(key)) {
            unit.remove();
            return;
        }
        initializing.add(unit);
        const loaded = await providerScript(unit);
        initializing.delete(unit);
        if (!loaded || !hasConsent() || !unit.isConnected || initializedUnits.has(key)) {
            unit.remove();
            return;
        }
        if (slot.hidden || unit.clientWidth === 0) return;
        initializedUnits.add(key);
        try {
            (window.adsbygoogle = window.adsbygoogle || []).push({});
            unit.dataset.googleInitialized = 'true';
        } catch {
            unit.remove();
        }
    }

    function update() {
        const device = desktop.matches ? 'desktop' : tablet.matches ? 'tablet' : 'mobile';
        const now = Date.now() / 1000;
        const consentGranted = hasConsent();
        for (const item of inventory) {
            const {slot, sidebar, templates} = item;
            const eligible = template => template.dataset.adDevices.split(' ').includes(device)
                && (!template.dataset.adEnd || Number(template.dataset.adEnd) > now);
            const template = item.mounted ?? templates.find(eligible);
            const googleTemplate = template?.content.querySelector('ins[data-google-script]');
            if (googleTemplate && !consentGranted && slot.querySelector('ins[data-google-script]')) {
                slot.replaceChildren(...templates);
                item.consentRevoked = true;
            }
            if (item.expired || !template || !eligible(template) || (sidebar && !rails.matches)
                || (googleTemplate && (!consentGranted || (item.consentRevoked && initializedUnits.has(unitKey(googleTemplate)))))) {
                slot.hidden = true;
                continue;
            }
            slot.hidden = false;
            if ((item.mounted && !item.consentRevoked) || slot.clientWidth === 0) {
                const existing = slot.querySelector('ins[data-google-script]:not([data-google-initialized])');
                if (existing && slot.clientWidth > 0) initialize(existing, slot);
                continue;
            }

            item.mounted = template;
            item.consentRevoked = false;
            const content = document.importNode(template.content, true);
            content.querySelector('img')?.addEventListener('error', () => {
                // Preserve the reserved space when a creative fails to load.
                slot.querySelector('a')?.remove();
                slot.querySelector('p')?.remove();
            }, {once: true});
            slot.append(content);
            const google = slot.querySelector('ins[data-google-script]');
            if (google) initialize(google, slot);
        }
    }

    function stopExpired() {
        const now = Date.now() / 1000;
        for (const item of inventory) {
            const end = Number(item.mounted?.dataset.adEnd);
            if (end > 0 && end <= now) {
                item.expired = true;
                item.slot.replaceChildren();
                item.slot.hidden = true;
            }
        }
    }

    for (const breakpoint of [desktop, tablet, rails]) breakpoint.addEventListener('change', update);
    window.addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });
    const endTimes = new Set(inventory.flatMap(item => item.templates.map(node => Number(node.dataset.adEnd))).filter(Boolean));
    for (const end of endTimes) {
        const delay = end * 1000 - Date.now();
        if (delay > 0 && delay <= 2147483647) setTimeout(stopExpired, delay + 50);
    }
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) stopExpired();
    });
    window.addEventListener('news:adsense-consent-changed', update);
    update();
})();
