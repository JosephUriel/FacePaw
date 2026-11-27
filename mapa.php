<?php
require_once __DIR__ . '/app/bootstrap.php';

$reports = [];
$dbError = false;

try {
    $pdo = db();

    $sql = "SELECT r.*,
                   (SELECT f.archivo FROM fotos f WHERE f.reporte_id = r.id ORDER BY f.id LIMIT 1) archivo
            FROM reportes r
            WHERE r.estado = 'activo'
            ORDER BY r.creado_en DESC";
    $reports = $pdo->query($sql)->fetchAll();
} catch (Throwable $e) {
    $dbError = true;
}

function photo_url(?string $p): string {
    return url($p ?: 'assets/paw-placeholder.svg');
}

?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa de mascotas · PetLocate</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@5.6.0/dist/maplibre-gl.css">
    <link rel="stylesheet" href="<?= h(url('assets/pages/mapa-base.css')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/mapa.css?v=20261123-compartido')) ?>">
</head>
<body class="map-page-body">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="map-stage">
    <div id="map" class="petlocate-map" role="region" aria-label="Mapa de reportes de mascotas"></div>

    <div class="map-toolbar">
        <div class="map-search" role="search" aria-label="Buscar reportes">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            <input id="search-input" type="search" placeholder="Busca una mascota o una zona" aria-label="Busca una mascota o una zona" autocomplete="off">
        </div>
        <?php if ($dbError): ?>
            <p class="map-notice" role="status">No se pudieron cargar los reportes. Intenta recargar la página.</p>
        <?php elseif (!$reports): ?>
            <p class="map-notice" role="status">Aún no hay reportes activos en el mapa.</p>
        <?php else: ?>
            <p id="no-cards-notice" class="map-notice" role="status" hidden>No hay reportes que coincidan con tu búsqueda.</p>
        <?php endif; ?>
        <p id="map-library-status" class="map-notice" role="status" hidden>El mapa no pudo cargar. Intenta recargar la página.</p>
    </div>

    <div class="map-actions">
        <details id="map-filter-picker" class="map-action-picker" name="map-controls">
            <summary title="Filtros" aria-label="Filtros de reportes">
                <span class="material-symbols-outlined" aria-hidden="true">tune</span>
                <span id="map-filter-count" class="map-filter-count" aria-hidden="true" hidden></span>
            </summary>
            <div class="map-action-panel map-filter-panel" role="group" aria-labelledby="map-filter-title">
                <div class="map-filter-heading">
                    <h2 id="map-filter-title">Filtros</h2>
                    <button id="reset-map-filters" type="button" hidden>Limpiar</button>
                </div>
                <fieldset>
                    <legend>Estado</legend>
                    <div class="map-type-filters">
                        <button type="button" data-type="" aria-pressed="true">Todos</button>
                        <button type="button" data-type="perdida" aria-pressed="false">Perdidas</button>
                        <button type="button" data-type="encontrada" aria-pressed="false">Encontradas</button>
                    </div>
                </fieldset>
                <label for="species-filter">Especie</label>
                <select id="species-filter">
                    <option value="">Todas las especies</option>
                    <option value="perro">Perros</option>
                    <option value="gato">Gatos</option>
                    <option value="otro">Otros</option>
                </select>
                <label for="district-filter">Zona</label>
                <select id="district-filter">
                    <option value="">Todas las zonas</option>
                    <option value="wanchaq">Wanchaq</option>
                    <option value="sebastián">San Sebastián</option>
                    <option value="santiago">Santiago</option>
                    <option value="jerónimo">San Jerónimo</option>
                    <option value="cusco">Cusco Centro</option>
                </select>
            </div>
        </details>
        <button type="button" onclick="locateUserGPS()" title="Mi ubicación" aria-label="Mi ubicación">
            <span class="material-symbols-outlined" aria-hidden="true">my_location</span>
        </button>
        <button type="button" onclick="centerCusco()" title="Centrar en Cusco" aria-label="Centrar en Cusco">
            <span class="material-symbols-outlined" aria-hidden="true">filter_center_focus</span>
        </button>
        <details class="map-action-picker" name="map-controls">
            <summary title="Estilo del mapa" aria-label="Estilo del mapa">
                <span class="material-symbols-outlined" aria-hidden="true">layers</span>
            </summary>
            <div class="map-action-panel map-style-options" role="group" aria-label="Estilos del mapa">
                <button type="button" data-map-view="positron" aria-pressed="false"><i class="map-style-swatch light"></i> Claro</button>
                <button type="button" data-map-view="dark" aria-pressed="false"><i class="map-style-swatch dark"></i> Nocturno</button>
                <button type="button" data-map-view="streets" aria-pressed="true"><i class="map-style-swatch streets"></i> Clásico</button>
                <p id="map-view-status" class="map-style-status" role="status" hidden></p>
            </div>
        </details>
    </div>

    <?php if ($reports): ?>
        <section id="map-results" class="map-results" aria-label="Reportes visibles">
            <div class="map-results-heading">
                <h1 id="map-results-count" aria-live="polite"><?= count($reports) ?> reportes</h1>
                <div class="map-results-navigation">
                    <button type="button" id="previous-report" aria-label="Reportes anteriores">
                        <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                    </button>
                    <button type="button" id="next-report" aria-label="Más reportes">
                        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                    </button>
                </div>
            </div>
            <div id="map-report-list" class="map-report-list">
                <?php foreach ($reports as $r): ?>
                    <article class="map-report-card" id="map-card-<?= (int) $r['id'] ?>" data-id="<?= (int) $r['id'] ?>">
                        <img src="<?= h(photo_url($r['archivo'])) ?>" alt="" loading="lazy">
                        <div class="map-report-info">
                            <span class="map-report-state <?= $r['tipo'] === 'perdida' ? 'lost' : 'found' ?>">
                                <?= $r['tipo'] === 'perdida' ? 'Perdida' : 'Encontrada' ?>
                            </span>
                            <h2><?= h($r['nombre'] ?: 'Mascota sin nombre') ?></h2>
                            <p><?= h($r['direccion_referencia']) ?></p>
                            <div class="map-report-links">
                                <button type="button" onclick="focusPet(<?= (int) $r['id'] ?>)"
                                    <?= !isset($r['latitud'], $r['longitud']) ? 'disabled' : '' ?>>Ubicar</button>
                                <a href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>">Ficha →</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" onerror="document.getElementById('map-library-status').hidden = false"></script>
<script src="<?= h(url('assets/pages/mapa-estilos.js?v=20261123-compartido')) ?>"></script>
<script>
const rawPoints = <?= json_encode(array_map(fn($r) => [
    'id'      => (int) $r['id'],
    'tipo'    => $r['tipo'],
    'nombre'  => $r['nombre'] ?: 'Mascota sin nombre',
    'especie' => $r['especie'],
    'color'   => $r['color'],
    'patron'  => $r['patron'] ?? '',
    'zona'    => $r['direccion_referencia'],
    'fecha'   => $r['fecha_evento'],
    'lat'     => isset($r['latitud']) ? (float) $r['latitud'] : null,
    'lng'     => isset($r['longitud']) ? (float) $r['longitud'] : null,
    'img'     => photo_url($r['archivo']),
    'url'     => url('detalle.php?id=' . (int) $r['id']),
], $reports), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG) ?>;

const cuscoCenter = [-13.53195, -71.96746];
const isMobile = window.innerWidth < 768;
const initialZoom = isMobile ? 12 : 13;

const map = L.map('map', {
    zoomControl: false,
    minZoom: 1,
    maxZoom: 19
}).setView(cuscoCenter, initialZoom);

if (!isMobile) {
    L.control.zoom({ position: 'bottomright' }).addTo(map);
}

configurePetLocateMap(map);

const markersLayer = L.layerGroup().addTo(map);
const markersMap = new Map();
let currentType = '';
let currentSpecies = '';
let currentDistrict = '';
let currentQuery = '';
let userGpsMarker = null;

function createPinIcon(type, imgUrl) {
    return L.divIcon({
        className: 'custom-map-pin',
        iconSize: [40, 46],
        iconAnchor: [20, 43],
        popupAnchor: [0, -40],
        html: `
            <div class="map-pin-shell ${type === 'perdida' ? 'lost' : 'found'}">
                <div class="map-pin-avatar">
                    <span class="map-pin-photo">
                        <img src="${escapeHtml(imgUrl)}" alt=""
                             onerror="this.onerror=null;this.src='assets/paw-placeholder.svg'">
                    </span>
                </div>
            </div>
        `
    });
}

function buildPopup(p) {
    const isLost = p.tipo === 'perdida';
    const badgeText = isLost ? 'Se busca' : 'Encontrada';
    return `
        <div class="map-popup">
            <div class="map-popup-photo">
                <img src="${escapeHtml(p.img)}" alt="${escapeHtml(p.nombre)}" onerror="this.onerror=null;this.src='assets/paw-placeholder.svg'">
                <span class="map-popup-badge ${isLost ? 'lost' : 'found'}">
                    ${badgeText}
                </span>
                <span class="map-popup-date">
                    ${escapeHtml(p.fecha)}
                </span>
            </div>
            <div class="map-popup-body">
                <h4>${escapeHtml(p.nombre)}</h4>
                <p class="map-popup-meta">
                    🐾 ${escapeHtml(p.especie)} · 🎨 ${escapeHtml(p.color)}
                </p>
                <p class="map-popup-location">
                    📍 ${escapeHtml(p.zona)}
                </p>
                <a class="map-popup-link ${isLost ? 'lost' : 'found'}" href="${p.url}">
                    <span>Ver ficha del reporte</span> →
                </a>
            </div>
        </div>
    `;
}

function normalizeSearch(value) {
    return (value || '').toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
}

function renderMapAndList() {
    markersLayer.clearLayers();
    markersMap.clear();

    const filtered = rawPoints.filter(p => {
        if (currentType && p.tipo !== currentType) return false;
        if (currentSpecies) {
            const esp = (p.especie || '').toLowerCase();
            if (currentSpecies === 'perro' && esp !== 'perro') return false;
            if (currentSpecies === 'gato' && esp !== 'gato') return false;
            if (currentSpecies === 'otro' && (esp === 'perro' || esp === 'gato')) return false;
        }
        if (currentDistrict) {
            if (!normalizeSearch(p.zona).includes(currentDistrict)) return false;
        }
        if (currentQuery) {
            const fields = [p.nombre, p.color, p.especie, p.zona];
            if (!fields.some(field => normalizeSearch(field).includes(currentQuery))) return false;
        }
        return true;
    });

    const activeIds = new Set(filtered.map(p => p.id));

    filtered.forEach(p => {
        if (!Number.isFinite(p.lat) || p.lat < -90 || p.lat > 90 ||
            !Number.isFinite(p.lng) || p.lng < -180 || p.lng > 180) return;

        const icon = createPinIcon(p.tipo, p.img);
        const marker = L.marker([p.lat, p.lng], {
            icon,
            title: `${p.nombre} · ${p.tipo === 'perdida' ? 'Se busca' : 'Encontrada'}`,
            riseOnHover: true
        });

        marker.bindPopup(buildPopup(p), {
            maxWidth: 258,
            autoPan: true,
            autoPanPaddingTopLeft: [15, Math.min(115, map.getSize().y / 4)],
            autoPanPaddingBottomRight: [15, Math.min(150, map.getSize().y / 4)]
        });

        marker.on('click', () => {
            highlightCard(p.id);
        });

        marker.addTo(markersLayer);
        markersMap.set(p.id, marker);
    });

    document.querySelectorAll('.map-report-card').forEach(card => {
        card.hidden = !activeIds.has(Number(card.dataset.id));
        card.classList.remove('active-card');
    });

    const results = document.getElementById('map-results');
    const count = document.getElementById('map-results-count');
    const noResults = document.getElementById('no-cards-notice');
    if (results) results.hidden = filtered.length === 0;
    if (count) count.textContent = filtered.length === 1 ? '1 reporte' : filtered.length + ' reportes';
    if (noResults) noResults.hidden = filtered.length > 0;
    const list = document.getElementById('map-report-list');
    if (list) list.scrollLeft = 0;
    refreshReportNavigation();
}

function focusPet(id) {
    const marker = markersMap.get(id);
    if (!marker) return;

    const { lat, lng } = marker.getLatLng();
    const offsetLat = window.innerWidth < 768 ? lat - 0.0035 : lat;
    map.flyTo([offsetLat, lng], 15, { animate: true, duration: 0.7 });

    setTimeout(() => {
        if (markersMap.get(id) === marker) marker.openPopup();
    }, 750);

    highlightCard(id);
}

function highlightCard(id) {
    document.querySelectorAll('.map-report-card').forEach(card => {
        card.classList.toggle('active-card', Number(card.dataset.id) === id);
    });
    document.getElementById('map-card-' + id)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
}

function locateUserGPS() {
    if (!navigator.geolocation) {
        alert('Tu teléfono no permite geolocalización.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        pos => {
            const { latitude: lat, longitude: lng } = pos.coords;
            map.flyTo([lat, lng], 15, { animate: true });

            if (userGpsMarker) {
                userGpsMarker.setLatLng([lat, lng]);
            } else {
                const gpsIcon = L.divIcon({
                    className: 'custom-map-pin',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                    html: `
                        <div class="gps-pin-shell">
                            <span class="gps-pin-pulse"></span>
                            <div class="gps-pin-dot"></div>
                        </div>
                    `
                });

                userGpsMarker = L.marker([lat, lng], { icon: gpsIcon })
                    .addTo(map)
                    .bindPopup('<strong class="gps-popup">📍 Tu ubicación GPS</strong>')
                    .openPopup();
            }
        },
        () => {
            alert('Activa la ubicación en los ajustes de tu teléfono para localizarte.');
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

function centerCusco() {
    map.flyTo(cuscoCenter, initialZoom, { animate: true });
}

function refreshReportNavigation() {
    const list = document.getElementById('map-report-list');
    if (!list) return;
    document.getElementById('previous-report').disabled = list.scrollLeft < 1;
    document.getElementById('next-report').disabled = list.scrollLeft + list.clientWidth >= list.scrollWidth - 1;
}

function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('search-input');
    const species = document.getElementById('species-filter');
    const district = document.getElementById('district-filter');
    const typeButtons = document.querySelectorAll('[data-type]');
    const reportList = document.getElementById('map-report-list');
    const filterPicker = document.getElementById('map-filter-picker');
    const filterSummary = filterPicker.querySelector('summary');
    const filterCount = document.getElementById('map-filter-count');
    const resetFilters = document.getElementById('reset-map-filters');

    function applyFilters() {
        currentSpecies = species.value;
        currentDistrict = normalizeSearch(district.value);
        typeButtons.forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.type === currentType));
        });

        const count = [currentType, currentSpecies, currentDistrict].filter(Boolean).length;
        filterCount.textContent = count;
        filterCount.hidden = count === 0;
        resetFilters.hidden = count === 0;
        const activeLabel = count === 1 ? '1 filtro activo' : `${count} filtros activos`;
        filterSummary.setAttribute('aria-label', count ? `Filtros de reportes, ${activeLabel}` : 'Filtros de reportes');
        renderMapAndList();
    }

    search.addEventListener('input', () => {
        currentQuery = normalizeSearch(search.value.trim());
        renderMapAndList();
    });
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter' && markersMap.size === 1) {
            focusPet(markersMap.keys().next().value);
        }
    });
    species.addEventListener('change', applyFilters);
    district.addEventListener('change', applyFilters);
    typeButtons.forEach(button => {
        button.addEventListener('click', () => {
            currentType = button.dataset.type;
            applyFilters();
        });
    });
    resetFilters.addEventListener('click', () => {
        currentType = '';
        species.value = '';
        district.value = '';
        applyFilters();
        typeButtons[0].focus();
    });
    filterPicker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && filterPicker.open) {
            filterPicker.open = false;
            filterSummary.focus();
        }
    });
    document.addEventListener('click', event => {
        if (filterPicker.open && !filterPicker.contains(event.target)) filterPicker.open = false;
    });

    if (reportList) {
        document.getElementById('previous-report').addEventListener('click', () => {
            reportList.scrollBy({ left: -reportList.clientWidth, behavior: 'smooth' });
        });
        document.getElementById('next-report').addEventListener('click', () => {
            reportList.scrollBy({ left: reportList.clientWidth, behavior: 'smooth' });
        });
        reportList.addEventListener('scroll', refreshReportNavigation, { passive: true });
        window.addEventListener('resize', refreshReportNavigation);
    }

    renderMapAndList();
    const requestedId = Number(new URLSearchParams(window.location.search).get('reporte'));
    if (markersMap.has(requestedId)) focusPet(requestedId);
});
</script>
<script defer src="https://unpkg.com/maplibre-gl@5.6.0/dist/maplibre-gl.js"></script>
<script defer src="https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.1.3/leaflet-maplibre-gl.js"></script>

</body>
</html>
