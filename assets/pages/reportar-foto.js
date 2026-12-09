{
    const photoSection = document.querySelector('.report-photo');
    const input = photoSection.querySelector('input[type=file]');
    const status = photoSection.querySelector('#analysis-status');
    const button = photoSection.querySelector('#analyze');
    const fields = ['especie', 'color', 'patron', 'pelo', 'orejas'].map(id => document.getElementById(id));
    let analysis;

    const removeSuggestion = field => {
        field.classList.remove('detected');
        field.removeAttribute('title');
    };

    fields.forEach(field => field.addEventListener('change', () => removeSuggestion(field)));

    async function analyzePhoto(file) {
        const {signal} = analysis = new AbortController();
        const pendingFields = new Set(fields.filter(field => !field.value || field.classList.contains('detected')));
        const preserveEdit = event => pendingFields.delete(event.currentTarget);
        fields.forEach(field => field.addEventListener('change', preserveEdit, {signal}));
        button.disabled = true;
        status.textContent = photoSection.dataset.loading;

        const body = new FormData();
        body.append('foto', file);

        try {
            const response = await fetch(photoSection.dataset.analysisUrl, {method: 'POST', body, signal});
            const data = await response.json();
            if (signal.aborted) return;
            if (!response.ok || !data.ok) throw new Error(data.error);

            for (const field of pendingFields) {
                if (field.value && !field.classList.contains('detected')) continue;
                const suggestion = data.atributos?.[field.id];
                const value = typeof suggestion === 'object' ? suggestion?.valor : suggestion;
                const confidence = Number(suggestion?.confianza || 0);
                if (!value || (confidence && confidence < 0.20)) continue;
                const option = [...field.options].find(item => item.value.toLowerCase() === String(value).toLowerCase());
                if (option) {
                    field.value = option.value;
                    field.classList.add('detected');
                    field.title = photoSection.dataset.detected;
                }
            }
            status.textContent = data.modo === 'local' ? photoSection.dataset.unavailable : photoSection.dataset.ready;
        } catch {
            if (signal.aborted) return;
            status.textContent = photoSection.dataset.failed;
        } finally {
            if (!signal.aborted) {
                analysis.abort();
                button.disabled = false;
            }
        }
    }

    input.addEventListener('photo-selection', event => {
        analysis?.abort();
        for (const field of fields) {
            if (!field.classList.contains('detected')) continue;
            field.value = '';
            removeSuggestion(field);
        }
        const file = event.detail[0];
        button.disabled = !file;
        if (file) {
            analyzePhoto(file);
        } else {
            status.textContent = photoSection.dataset.missing;
        }
    });

    button.addEventListener('click', () => {
        if (input.files[0] && input.validity.valid) analyzePhoto(input.files[0]);
    });
}
