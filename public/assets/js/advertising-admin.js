document.querySelectorAll('[data-ad-editor]').forEach(form => {
    const provider = form.querySelector('[data-ad-provider]');
    const update = () => {
        form.querySelectorAll('[data-ad-fields]').forEach(fields => {
            fields.hidden = fields.dataset.adFields !== provider.value;
            fields.disabled = fields.hidden;
        });
    };
    provider.addEventListener('change', update);
    update();
});
