/* Minimal Phase 04 admin form double-submit guard using jQuery */
(function ($) {
    'use strict';

    $(function () {
        $('[data-ai-provider-select]').on('change', function () {
            var option = this.options[this.selectedIndex];
            $('[name="endpoint"]').val(option.getAttribute('data-endpoint'));
            $('[name="display_name"]').val(option.getAttribute('data-name'));
        });
        var mediaPickerOpener = null;
        var mediaPickerReady = false;
        var mediaPickerClosePending = false;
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
            if (event.origin !== window.location.origin || !modal || event.source !== modal.querySelector('iframe').contentWindow || !data || data.kind !== 'media-selection' || !Number.isSafeInteger(data.id) || data.id < 1 || !['featured_media_id','og_image_media_id','logo_media_id','favicon_media_id'].includes(data.target)) return;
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
        });
        $('#media-picker-modal').on('hidden.bs.modal', function () {
            mediaPickerReady = false;
            mediaPickerClosePending = false;
            this.querySelector('iframe').src = 'about:blank';
            if (mediaPickerOpener && mediaPickerOpener.isConnected) mediaPickerOpener.focus();
        });
        $('form[data-single-submit]').on('submit', function (event) {
            var $form = $(this);
            if ($form.data('submitting')) { event.preventDefault(); return; }
            $form.data('submitting', true);
            var submitter = event.originalEvent && event.originalEvent.submitter;
            if (submitter && submitter.hasAttribute('formaction')) { this.action = submitter.formAction; }
            if (submitter && submitter.name) { $('<input>', {type: 'hidden', name: submitter.name, value: submitter.value}).appendTo(this); }
            $form.find('button[type="submit"]').prop('disabled', true);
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
            $(this).closest('[data-repeat-row]').remove();
        });
    });
})(window.jQuery);
