/* Minimal Phase 04 admin form double-submit guard using jQuery */
(function ($) {
    'use strict';

    $(function () {
        document.querySelector('[data-form-errors]')?.focus();
        document.querySelectorAll('.is-invalid').forEach(function (field) {
            field.setAttribute('aria-invalid', 'true');
            if (field.hasAttribute('aria-describedby') || !field.id) return;
            var feedback = field.nextElementSibling;
            if (feedback?.classList.contains('invalid-feedback')) {
                feedback.id = feedback.id || field.id + '-error';
                field.setAttribute('aria-describedby', feedback.id);
            }
        });
        document.querySelectorAll('.admin-table-wrap[role="region"], .table-responsive[role="region"]').forEach(function (region) {
            var update = function () {
                if (region.scrollWidth > region.clientWidth + 1) region.tabIndex = 0;
                else region.removeAttribute('tabindex');
            };
            update();
            if (typeof ResizeObserver !== 'undefined') {
                var observer = new ResizeObserver(update);
                observer.observe(region);
                var table = region.querySelector('table');
                if (table) observer.observe(table);
            }
        });
        $('[data-ai-provider-select]').on('change', function () {
            var option = this.options[this.selectedIndex];
            $('[name="endpoint"]').val(option.getAttribute('data-endpoint'));
            $('[name="display_name"]').val(option.getAttribute('data-name'));
        });
        var mediaPickerOpener = null;
        var mediaPickerReady = false;
        var mediaPickerClosePending = false;
        if (document.body.hasAttribute('data-media-picker-document') && window.parent !== window) {
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape' || event.defaultPrevented) return;
                event.preventDefault();
                window.parent.postMessage({kind: 'media-picker-cancel'}, window.location.origin);
            });
        }
        $('[data-open-media-picker]').on('click', function () {
            var modal = document.getElementById('media-picker-modal');
            var target = $(this).attr('data-open-media-picker');
            mediaPickerOpener = this;
            mediaPickerReady = false;
            mediaPickerClosePending = false;
            modal.querySelector('iframe').src = modal.getAttribute('data-picker-url') + '?picker=' + encodeURIComponent(target);
            bootstrap.Modal.getOrCreateInstance(modal).show(this);
        });
        $('[data-media-select]').on('click', function () {
            if (window.parent === window) return;
            window.parent.postMessage({kind: 'media-selection', target: $(this).attr('data-media-target'), id: Number($(this).attr('data-media-select')), label: $(this).attr('data-media-label'), preview: $(this).attr('data-media-preview')}, window.location.origin);
        });
        window.addEventListener('message', function (event) {
            var data = event.data;
            var modal = document.getElementById('media-picker-modal');
            if (event.origin !== window.location.origin || !modal || !mediaPickerOpener || event.source !== modal.querySelector('iframe').contentWindow || !data) return;
            if (data.kind === 'media-picker-cancel') {
                if (mediaPickerReady) bootstrap.Modal.getOrCreateInstance(modal).hide();
                else mediaPickerClosePending = true;
                return;
            }
            if (data.kind !== 'media-selection' || data.target !== mediaPickerOpener.getAttribute('data-open-media-picker') || !Number.isSafeInteger(data.id) || data.id < 1 || !['featured_media_id','og_image_media_id','logo_media_id','favicon_media_id'].includes(data.target)) return;
            var select = document.querySelector('select[name="' + data.target + '"]');
            if (!select) return;
            var option = Array.from(select.options).find(function (o) { return o.value === String(data.id); });
            if (!option) { option = new Option(String(data.label), String(data.id)); select.add(option); }
            select.value = String(data.id);
            var image = document.querySelector('[data-selected-media-preview="' + data.target + '"]');
            var preview = new URL(data.preview, window.location.origin);
            if (image && preview.origin === window.location.origin) { image.src = preview.href; image.hidden = false; }
            if (mediaPickerReady) bootstrap.Modal.getOrCreateInstance(modal).hide();
            else mediaPickerClosePending = true;
        });
        $('#media-picker-modal').on('shown.bs.modal', function () {
            mediaPickerReady = true;
            if (mediaPickerClosePending) bootstrap.Modal.getOrCreateInstance(this).hide();
            else this.querySelector('.btn-close').focus();
        });
        $('#media-picker-modal').on('hidden.bs.modal', function () {
            mediaPickerReady = false;
            mediaPickerClosePending = false;
            this.querySelector('iframe').src = 'about:blank';
            if (mediaPickerOpener && mediaPickerOpener.isConnected) mediaPickerOpener.focus();
            mediaPickerOpener = null;
        });
        $('form[data-single-submit]').on('submit', function (event) {
            var $form = $(this);
            if (event.isDefaultPrevented() || $form.data('submitting')) { event.preventDefault(); return; }
            $form.data('submitting', true);
            var submitter = event.originalEvent && event.originalEvent.submitter;
            var message = submitter?.getAttribute('data-loading-text');
            if (message) $('<div>', {role: 'status', class: 'visually-hidden', 'data-submission-status': ''}).text(message).insertAfter(this);
            $form.attr('aria-busy', 'true');
            // Keep the clicked button eligible during native form-data construction.
            window.setTimeout(function () {
                $form.find(':submit:enabled').attr('data-submit-locked', '').prop('disabled', true);
            }, 0);
        });
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;
            $('form[data-single-submit]').removeData('submitting').removeAttr('aria-busy');
            $('[data-submit-locked]').removeAttr('data-submit-locked').prop('disabled', false);
            $('[data-submission-status]').remove();
        });
        $('[data-editor-toolbar]').on('click', '[data-format]', function () {
            var input = document.getElementById($(this).closest('[data-editor-toolbar]').attr('data-editor-toolbar'));
            var tag = $(this).attr('data-format');
            var text = input.value.slice(input.selectionStart, input.selectionEnd) || 'Text';
            var formatted = tag === 'a' ? '<a href="https://">' + text + '</a>' : (tag === 'ul' || tag === 'ol' ? '<' + tag + '><li>' + text + '</li></' + tag + '>' : '<' + tag + '>' + text + '</' + tag + '>');
            input.setRangeText(formatted, input.selectionStart, input.selectionEnd, 'select');
            input.focus();
        });
        $('[data-repeat-add]').on('click', function () {
            var key = $(this).attr('data-repeat-add');
            var $list = $('[data-repeat-list="' + key + '"]');
            var index = Number($list.attr('data-next-index'));
            var limit = key === 'sources' ? 20 : 30;
            if ($list.children().length >= limit) { return; }
            var template = $('[data-repeat-template="' + key + '"]').html().replaceAll('__INDEX__', String(index));
            $list.append(template).attr('data-next-index', index + 1);
            $list.children().last().find('input, textarea').first().trigger('focus');
        });
        $(document).on('click', '[data-repeat-remove]', function () {
            var $row = $(this).closest('[data-repeat-row]');
            var next = $row.next().find('[data-repeat-remove]')[0] || $row.prev().find('[data-repeat-remove]')[0];
            var key = $row.parent().attr('data-repeat-list');
            $row.remove();
            (next || $('[data-repeat-add]').filter(function () { return $(this).attr('data-repeat-add') === key; })[0])?.focus();
        });
    });
})(window.jQuery);
