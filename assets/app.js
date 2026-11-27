document.addEventListener('DOMContentLoaded', () => {
    const themeButton = document.querySelector('.nav-theme');
    if (themeButton) {
        const root = document.documentElement;
        themeButton.setAttribute('aria-pressed', String(root.dataset.menuTheme !== 'light'));
        themeButton.hidden = false;
        themeButton.addEventListener('click', () => {
            const theme = root.dataset.menuTheme === 'light' ? 'dark' : 'light';
            root.dataset.menuTheme = theme;
            themeButton.setAttribute('aria-pressed', String(theme === 'dark'));
            try {
                localStorage.setItem('petl-menu-theme', theme);
            } catch {}
        });
    }

    const dock = document.querySelector('.nav-dock');
    if (dock) {
        document.addEventListener('click', event => {
            dock.querySelectorAll('.nav-dock-group[open]').forEach(group => {
                if (!group.contains(event.target)) group.open = false;
            });
        });

        dock.addEventListener('keydown', event => {
            const group = event.target.closest('.nav-dock-group[open]');
            if (event.key === 'Escape' && group) {
                group.open = false;
                group.querySelector('summary').focus();
            }
        });

        window.matchMedia('(max-width: 1024px)').addEventListener('change', event => {
            if (!event.matches) {
                dock.querySelectorAll('.nav-dock-group[open]').forEach(group => {
                    group.open = false;
                });
            }
        });
    }

    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirm || '¿Continuar?')) {
                e.preventDefault();
            }
        });
    });

    const file = document.querySelector('#foto');
    const preview = document.querySelector('#preview');

    if (file && preview) {
        file.addEventListener('change', () => {
            const f = file.files && file.files[0];
            if (f) {
                preview.src = URL.createObjectURL(f);
                preview.classList.remove('hide');
            }
        });
    }

    const searchFile = document.querySelector('#foto');
    const searchPreview = document.querySelector('#search-preview');
    const searchName = document.querySelector('#foto-name');
    if (searchFile && searchPreview) {
        searchFile.addEventListener('change', () => {
            const selected = searchFile.files && searchFile.files[0];
            if (!selected) return;
            searchPreview.src = URL.createObjectURL(selected);
            searchPreview.classList.remove('hide');
            if (searchName) searchName.textContent = selected.name + ' · ' + (selected.size / 1024 / 1024).toFixed(1) + ' MB';
        });
    }
});
