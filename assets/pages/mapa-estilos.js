function configurePetLocateMap(map) {
    const osmCredit = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    const streetsLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        className: 'map-street-tiles',
        attribution: osmCredit
    }).addTo(map);

    const buttons = document.querySelectorAll('[data-map-view]');
    const status = document.getElementById('map-view-status');
    const attribution = '<a href="https://openfreemap.org/">OpenFreeMap</a> | '
        + '&copy; <a href="https://openmaptiles.org/">OpenMapTiles</a> | ' + osmCredit;
    const styles = {
        positron: 'https://tiles.openfreemap.org/styles/positron',
        dark: 'https://tiles.openfreemap.org/styles/dark'
    };
    let vectorLayer = null;
    let loadTimer;
    let vectorVisible = false;

    function updatePicker(view, message) {
        buttons.forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.mapView === view));
        });
        if (!status) return;
        status.textContent = message;
        status.hidden = !message;
    }

    function showStreets(message = '') {
        clearTimeout(loadTimer);
        if (!map.hasLayer(streetsLayer)) streetsLayer.addTo(map);
        if (vectorLayer) map.removeLayer(vectorLayer);
        if (vectorVisible) map.attributionControl.removeAttribution(attribution);
        vectorVisible = false;
        vectorLayer = null;
        updatePicker('streets', message);
    }

    function changeStyle(view, announceFailure = true) {
        const failure = announceFailure ? 'Estilo no disponible. Mostrando el mapa clásico.' : '';
        showStreets();
        if (view === 'streets') return;
        if (!window.maplibregl || typeof L.maplibreGL !== 'function') {
            updatePicker('streets', failure);
            return;
        }

        const layer = L.maplibreGL({ style: styles[view], attributionControl: false });
        try {
            layer.addTo(map);
        } catch {
            // The adapter may attach its container before WebGL initialization fails.
            if (map.hasLayer(layer)) {
                try { map.removeLayer(layer); } catch { /* Streets are still visible. */ }
            }
            updatePicker('streets', failure);
            return;
        }

        vectorLayer = layer;
        updatePicker(view, 'Cargando estilo…');
        const renderer = layer.getMaplibreMap();
        loadTimer = setTimeout(() => showStreets(failure), 10000);
        renderer.once('idle', () => {
            if (vectorLayer !== layer) return;
            clearTimeout(loadTimer);
            map.attributionControl.addAttribution(attribution);
            map.removeLayer(streetsLayer);
            vectorVisible = true;
            updatePicker(view, '');
        });
        renderer.on('webglcontextlost', () => {
            if (vectorLayer === layer) showStreets(failure);
        });
    }

    buttons.forEach(button => {
        button.addEventListener('click', () => changeStyle(button.dataset.mapView));
    });

    document.addEventListener('DOMContentLoaded', () => changeStyle('positron', false));
}
