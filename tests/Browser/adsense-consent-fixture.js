(() => {
    let granted = false;
    window.newsAdSenseConsent = {isGranted: () => granted};

    function updateConsent(next) {
        if (granted === next) return;
        granted = next;
        window.dispatchEvent(new Event('news:adsense-consent-changed'));
    }

    function onConsentData(data, success) {
        // This decision only gates the synthetic display fixture. Live consent requires its own verification.
        updateConsent(success === true
            && data?.cmpId === 300
            && data.cmpStatus === 'loaded'
            && ['tcloaded', 'useractioncomplete'].includes(data.eventStatus)
            && data.gdprApplies === true
            && data.purpose?.consents?.[1] === true
            && data.vendor?.consents?.[755] === true);
    }

    const queue = window.googlefc?.callbackQueue;
    if (typeof queue?.push !== 'function') return;

    try {
        queue.push({
            CONSENT_API_READY() {
                try {
                    window.__tcfapi('addEventListener', 2, onConsentData);
                } catch {
                    updateConsent(false);
                }
            },
        });
    } catch {
        updateConsent(false);
    }
})();
