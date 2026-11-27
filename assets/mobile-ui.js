document.addEventListener('DOMContentLoaded', () => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    document.querySelectorAll('[data-carousel]').forEach(track => {
        const controls = document.querySelector(`[data-carousel-controls="${track.id}"]`);
        if (!controls) return;
        const prev = controls.querySelector('[data-carousel-prev]');
        const next = controls.querySelector('[data-carousel-next]');
        const refresh = () => {
            const max = track.scrollWidth - track.clientWidth;
            prev.disabled = track.scrollLeft < 4;
            next.disabled = track.scrollLeft >= max - 4;
            controls.hidden = max < 4;
        };
        const move = direction => {
            const card = [...track.children].find(item => !item.hidden);
            if (!card) return;
            const gap = parseFloat(getComputedStyle(track).gap) || 16;
            track.scrollBy({left: direction * (card.getBoundingClientRect().width + gap), behavior:reducedMotion.matches ? 'instant' : 'smooth'});
        };
        prev.addEventListener('click', () => move(-1));
        next.addEventListener('click', () => move(1));
        track.addEventListener('keydown', event => {
            if (event.target !== track || !['ArrowLeft','ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            move(event.key === 'ArrowLeft' ? -1 : 1);
        });
        track.addEventListener('scroll', refresh, {passive:true});
        new ResizeObserver(refresh).observe(track);
        new MutationObserver(() => { track.scrollLeft = 0; refresh(); }).observe(track, {subtree:true, attributes:true, attributeFilter:['hidden']});
        refresh();
    });

    const reportCards = document.querySelectorAll('[data-report-state]');
    const reportFilters = document.querySelectorAll('[data-report-filter]');
    const reportEmpty = document.querySelector('.report-filter-empty');
    reportFilters.forEach(button => button.addEventListener('click', () => {
        reportFilters.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        let visible = 0;
        reportCards.forEach(card => {
            card.hidden = button.dataset.reportFilter !== 'todos' && button.dataset.reportFilter !== card.dataset.reportState;
            if (!card.hidden) visible++;
        });
        if (reportEmpty) reportEmpty.hidden = visible > 0;
    }));

    const searchForm = document.getElementById('visual-search-form');
    const fileInput = document.getElementById('foto');
    if (searchForm && fileInput) {
        const submit = searchForm.querySelector('[type=submit]');
        const title = document.getElementById('photo-drop-title');
        const picker = document.getElementById('photo-picker-label');
        const status = document.querySelector('.photo-search-panel>[role=status]');
        fileInput.addEventListener('change', () => {
            const file = fileInput.files[0];
            const valid = !file || (['image/jpeg','image/png','image/webp'].includes(file.type) && file.size <= 8 * 1024 * 1024);
            fileInput.setCustomValidity(valid ? '' : 'Elige una imagen JPG, PNG o WEBP de máximo 8 MB.');
            title.textContent = file && valid ? 'Tu foto está lista' : 'Su foto puede ser el comienzo';
            picker.textContent = file ? 'Cambiar foto ↗' : 'Elegir de mi galería ↗';
            if (!valid) {
                document.getElementById('search-preview').classList.add('hide');
                status.textContent = 'La imagen debe ser JPG, PNG o WEBP y pesar como máximo 8 MB.';
            } else if (file) status.textContent = 'Todo listo. Pulsa Buscar coincidencias para comparar la foto.';
        });
        searchForm.addEventListener('submit', () => {
            submit.disabled = true;
            submit.textContent = 'Buscando coincidencias…';
            searchForm.setAttribute('aria-busy','true');
            status.textContent = 'Estamos comparando la imagen. Esto puede tardar unos momentos.';
        });
        window.addEventListener('pageshow', () => {
            submit.disabled = false;
            submit.textContent = 'Buscar coincidencias →';
            searchForm.removeAttribute('aria-busy');
        });
    }
    const reportForm = document.getElementById('report-form');
    if (reportForm) reportForm.addEventListener('submit', event => {
        if (!document.getElementById('latitud').value || !document.getElementById('longitud').value) {
            event.preventDefault();
            const coords = document.getElementById('coords');
            coords.textContent = 'Falta la ubicación. Toca el mapa para seleccionar un punto.';
            document.getElementById('report-location').scrollIntoView({behavior:reducedMotion.matches ? 'instant' : 'smooth',block:'center'});
            coords.setAttribute('tabindex','-1');
            coords.focus({preventScroll:true});
        }
    });
});
