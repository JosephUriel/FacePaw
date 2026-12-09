const outcome = document.getElementById('resultado-busqueda');
if (outcome && location.hash === '#resultado-busqueda' &&
    performance.getEntriesByType('navigation')[0]?.type === 'navigate') {
    outcome.focus({ preventScroll: true });
}

const photoForm = document.getElementById('photo-search-form');
if (photoForm) {
    const input = document.getElementById('search-photo');
    const submit = photoForm.querySelector('[type=submit]');
    const submitLabel = document.getElementById('photo-search-submit-label');
    const status = document.getElementById('photo-search-status');
    const initialLabel = submitLabel.textContent;

    input.addEventListener('photo-selection', event => {
        if (event.detail.length && !submit.disabled) photoForm.requestSubmit(submit);
    });
    photoForm.addEventListener('submit', () => {
        submit.disabled = true;
        submitLabel.textContent = photoForm.dataset.loadingLabel;
        photoForm.setAttribute('aria-busy', 'true');
        status.textContent = photoForm.dataset.loadingMessage;
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submitLabel.textContent = initialLabel;
        photoForm.removeAttribute('aria-busy');
        status.textContent = '';
    });
}
