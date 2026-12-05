function showMediaFallback(img) {
    if (!img.matches || !img.matches('img[data-media-fallback]')) return;
    var picture = img.closest('picture');
    if (!picture) return;
    picture.hidden = true;
    var fallback = picture.nextElementSibling;
    if (fallback) {
        fallback.hidden = false;
        if (img.alt) {
            fallback.removeAttribute('aria-hidden');
            fallback.setAttribute('role', 'img');
            fallback.setAttribute('aria-label', img.alt);
        }
    }
}
document.addEventListener('error', function (event) { showMediaFallback(event.target); }, true);
document.querySelectorAll('img[data-media-fallback]').forEach(function (img) {
    if (img.complete && img.naturalWidth === 0) showMediaFallback(img);
});

const siteNav = document.getElementById('site-nav');
const siteNavToggle = document.querySelector('.site-nav-toggle');
siteNav?.closest('.site-header').addEventListener('keydown', function (event) {
    if (event.key !== 'Escape' || !siteNavToggle?.getClientRects().length || !siteNav.classList.contains('show')
        || (event.target !== siteNavToggle && !siteNav.contains(event.target))) return;

    event.preventDefault();
    window.bootstrap.Collapse.getInstance(siteNav)?.hide();
    siteNavToggle.focus();
});

/* Shared jQuery & Bootstrap readiness */
(function ($) {
    'use strict';

    $(function () {
        var $status = $('#js-foundation-status');
        var bootstrapReady = typeof window.bootstrap !== 'undefined';

        $('body').attr('data-jquery-ready', 'true');
        $('body').attr('data-bootstrap-ready', bootstrapReady ? 'true' : 'false');

        if ($status.length) {
            $status.text(
                bootstrapReady
                    ? 'jQuery ' + $.fn.jquery + ' & Bootstrap 5 bundle initialized'
                    : 'jQuery ' + $.fn.jquery + ' initialized (Bootstrap JS missing)'
            );
        }
    });
})(window.jQuery);
