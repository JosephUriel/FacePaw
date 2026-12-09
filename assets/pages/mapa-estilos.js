const petLocateMapCenter = [-13.53195, -71.96746];
const petLocateMapPreferenceKey = 'petlocate-map-view';
const petLocateMapVectorStyles = {
    positron: 'https://tiles.openfreemap.org/styles/positron',
    dark: 'https://tiles.openfreemap.org/styles/dark'
};

function preferredPetLocateMapView() {
    let savedView;
    try { savedView = localStorage.getItem(petLocateMapPreferenceKey); } catch { /* Use the default. */ }
    return savedView === 'streets' || Object.hasOwn(petLocateMapVectorStyles, savedView) ? savedView : 'positron';
}

if (document.currentScript?.hasAttribute('data-prefetch-map-style') && !navigator.connection?.saveData) {
    const style = petLocateMapVectorStyles[preferredPetLocateMapView()];
    if (style) {
        fetch(style, { headers: { Accept: 'application/json' }, priority: 'low' })
            .then(response => response.arrayBuffer())
            .catch(() => {});
    }
}

function configurePetLocateMap(map) {
    const maxZoom = 19;
    map.setMaxZoom(maxZoom);
    const osmCredit = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    const streetsLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom,
        className: 'map-street-tiles',
        attribution: osmCredit
    });

    const buttons = document.querySelectorAll('[data-map-view]');
    const status = document.getElementById('map-view-status');
    const attribution = '<a href="https://openfreemap.org/">OpenFreeMap</a> | '
        + '&copy; <a href="https://openmaptiles.org/">OpenMapTiles</a> | ' + osmCredit;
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

    function clearVector() {
        clearTimeout(loadTimer);
        const layer = vectorLayer;
        vectorLayer = null;
        if (layer) map.removeLayer(layer);
        if (vectorVisible) map.attributionControl.removeAttribution(attribution);
        vectorVisible = false;
    }

    function showStreets(message = '') {
        clearVector();
        if (!map.hasLayer(streetsLayer)) streetsLayer.addTo(map);
        updatePicker('streets', message);
    }

    function changeStyle(view) {
        if (view === 'streets') {
            showStreets();
            return;
        }

        const failure = 'Estilo no disponible. Mostrando el mapa clásico.';
        if (!window.maplibregl || typeof L.maplibreGL !== 'function') {
            showStreets(failure);
            return;
        }

        clearVector();
        if (map.hasLayer(streetsLayer)) map.removeLayer(streetsLayer);
        const layer = L.maplibreGL({ style: petLocateMapVectorStyles[view], attributionControl: false });
        try {
            layer.addTo(map);
        } catch {
            // The adapter may attach its container before WebGL initialization fails.
            if (map.hasLayer(layer)) {
                try { map.removeLayer(layer); } catch { /* The renderer did not finish initializing. */ }
            }
            showStreets(failure);
            return;
        }

        vectorLayer = layer;
        updatePicker(view, 'Cargando mapa…');
        const renderer = layer.getMaplibreMap();
        loadTimer = setTimeout(() => showStreets(failure), 10000);
        renderer.once('idle', () => {
            if (vectorLayer !== layer) return;
            clearTimeout(loadTimer);
            map.attributionControl.addAttribution(attribution);
            vectorVisible = true;
            updatePicker(view, '');
        });
        renderer.on('webglcontextlost', () => {
            if (vectorLayer === layer) showStreets(failure);
        });
    }

    const initialView = preferredPetLocateMapView();
    if (initialView === 'streets') showStreets();
    else updatePicker(initialView, 'Cargando mapa…');

    function startMap() {
        document.removeEventListener('DOMContentLoaded', startMap);
        if (initialView !== 'streets') changeStyle(initialView);
        buttons.forEach(button => {
            button.addEventListener('click', () => {
                const view = button.dataset.mapView;
                try { localStorage.setItem(petLocateMapPreferenceKey, view); } catch { /* Storage is optional. */ }
                changeStyle(view);
            });
        });
    }

    const adapter = document.getElementById('petlocate-map-adapter');
    if (adapter && typeof L.maplibreGL !== 'function') {
        adapter.addEventListener('load', startMap, { once: true });
        document.addEventListener('DOMContentLoaded', startMap, { once: true });
    } else {
        startMap();
    }
}
