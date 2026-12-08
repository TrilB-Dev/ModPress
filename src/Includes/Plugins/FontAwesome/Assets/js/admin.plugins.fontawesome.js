document.addEventListener('change', (event) => {
    const field = event.target.closest('[name$="[fontawesome_type]"]');
    if (!field) {
        return;
    }

    const form = field.closest('form');
    if (!form) {
        return;
    }

    form.querySelectorAll('[data-visible-when-field="fontawesome_type"]').forEach((row) => {
        row.hidden = row.dataset.visibleWhenValue !== field.value;
    });
});