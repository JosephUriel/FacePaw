document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.home-filter-tabs button');
    const cards = document.querySelectorAll('.home-report-card');
    const search = document.getElementById('home-search');
    const empty = document.getElementById('home-no-results');
    let species = 'todos';
    const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    function filterReports() {
        const query = normalize(search?.value.trim() || '');
        let count = 0;
        cards.forEach(card => {
            const kind = card.dataset.species;
            const matchesSpecies = species === 'todos' || (species === 'otro' ? !['perro', 'gato'].includes(kind) : kind === species);
            card.hidden = !(matchesSpecies && normalize(card.dataset.search).includes(query));
            if (!card.hidden) count++;
        });
        if (empty) empty.hidden = count > 0;
    }
    buttons.forEach(button => button.addEventListener('click', () => {
        species = button.dataset.species;
        buttons.forEach(item => {
            item.classList.toggle('is-active', item === button);
            item.setAttribute('aria-pressed', String(item === button));
        });
        filterReports();
    }));
    search?.addEventListener('input', filterReports);
});
