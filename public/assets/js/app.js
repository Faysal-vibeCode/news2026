function showMediaFallback(img) {
    if (!img.matches || !img.matches('img[data-media-fallback]')) return;
    var picture = img.closest('picture');
    if (!picture) return;
    picture.hidden = true;
    var fallback = picture.nextElementSibling;
    if (fallback) {
        fallback.hidden = false;
        fallback.removeAttribute('aria-hidden');
        fallback.setAttribute('role', 'img');
        fallback.setAttribute('aria-label', img.alt || 'Image unavailable');
    }
}
document.addEventListener('error', function (event) { showMediaFallback(event.target); }, true);
document.querySelectorAll('img[data-media-fallback]').forEach(function (img) {
    if (img.complete && img.naturalWidth === 0) showMediaFallback(img);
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
