document.querySelectorAll('[data-photo-picker]').forEach(picker => {
    const input = picker.querySelector('input[type=file]');
    const label = picker.querySelector('[data-change-label]');
    const status = picker.querySelector('.photo-field-status');
    const icon = picker.querySelector('.photo-field-icon');
    const preview = picker.querySelector('.photo-field-preview');
    const filename = picker.querySelector('.photo-field-filename');
    const initialLabel = label.textContent;
    const limit = Number(picker.dataset.photoLimit);
    const formats = input.accept.split(',');
    const extensions = formats.includes('image/gif') ? /\.(jpe?g|png|webp|gif)$/i : /\.(jpe?g|png|webp)$/i;
    let previewUrl;

    const updatePreview = () => {
        const files = [...input.files];
        let error = '';
        if (files.length > limit) {
            error = picker.dataset.limitMessage.replace('{n}', limit);
        } else if (files.some(file => !file.size || file.size > 8 * 1024 * 1024 ||
            !(file.type ? formats.includes(file.type) : extensions.test(file.name)))) {
            error = picker.dataset.invalidMessage;
        }

        const file = error ? undefined : files[0];
        input.setCustomValidity(error);
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = file ? URL.createObjectURL(file) : undefined;
        if (previewUrl) preview.src = previewUrl;
        else preview.removeAttribute('src');
        preview.hidden = !file;
        icon.hidden = Boolean(file);
        filename.hidden = !file;
        filename.textContent = files.length > 1 && file ? picker.dataset.countMessage.replace('{n}', files.length) : file?.name ?? '';
        if (file) {
            preview.alt = files.length > 1 ? picker.dataset.firstPreview : picker.dataset.selectedPreview;
        }
        label.textContent = file ? label.dataset.changeLabel : initialLabel;
        status.textContent = error;
        return error ? [] : files;
    };

    input.addEventListener('change', () => {
        const files = updatePreview();
        input.dispatchEvent(new CustomEvent('photo-selection', {detail: files}));
    });
    window.addEventListener('pageshow', updatePreview);
});
