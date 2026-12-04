(() => {
    const desktop = matchMedia('(width >= 1024px)');
    const tablet = matchMedia('(width >= 768px)');
    const rails = matchMedia('(width >= 1440px)');
    const inventory = [...document.querySelectorAll('[data-ad-slot]')].map(slot => ({
        slot,
        sidebar: slot.matches('.ad-slot-left_sidebar_banner, .ad-slot-right_sidebar_banner'),
        templates: [...slot.querySelectorAll('template[data-ad-template]')],
        mounted: null,
        expired: false,
    }));

    function update() {
        const device = desktop.matches ? 'desktop' : tablet.matches ? 'tablet' : 'mobile';
        const now = Date.now() / 1000;
        for (const item of inventory) {
            const {slot, sidebar, templates} = item;
            const eligible = template => template.dataset.adDevices.split(' ').includes(device)
                && (!template.dataset.adEnd || Number(template.dataset.adEnd) > now);
            const template = item.mounted ?? templates.find(eligible);
            if (item.expired || !template || !eligible(template) || (sidebar && !rails.matches)) {
                slot.hidden = true;
                continue;
            }
            slot.hidden = false;
            if (item.mounted || slot.clientWidth === 0) continue;

            item.mounted = template;
            const content = document.importNode(template.content, true);
            content.querySelector('img')?.addEventListener('error', () => {
                // Preserve the reserved space when a creative fails to load.
                slot.querySelector('a')?.remove();
                slot.querySelector('p')?.remove();
            }, {once: true});
            slot.append(content);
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
    update();
})();
