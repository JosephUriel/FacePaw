<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/campanas.php';
require_once __DIR__ . '/app/veterinarias-mapa.php';
$clinics = [];

$reports = [];
$dbError = false;
$campaigns = [];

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

if (isset($pdo)) {
    try {
        $clinics = veterinarias_publicas($pdo);
    } catch (PDOException $e) {
        if (!db_tabla_ausente($e)) error_log($e->getMessage());
    }
    try {
        $campaigns = sedes_publicas_campanas($pdo);
    } catch (PDOException $e) {
        if (!db_tabla_ausente($e)) error_log($e->getMessage());
    }
}

function photo_url(?string $p): string {
    return url($p ?: 'assets/paw-placeholder.svg');
}

?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h(tr('Mapa de mascotas, campañas y veterinarias')) ?> · FacePaw</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <?php include __DIR__ . '/partials/mapa-estilos.php'; ?>
    <link rel="stylesheet" href="<?= h(url('assets/pages/mapa.css?v=20261128-radar')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/veterinarias-mapa.css?v=3')) ?>">
</head>
<body class="map-page-body">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="map-stage">
    <div id="map" class="petlocate-map" role="region" aria-label="<?= h(tr('Mapa de mascotas, campañas y veterinarias')) ?>"></div>

    <div class="map-toolbar">
        <div class="map-search" role="search" aria-label="<?= h(tr('Buscar en el mapa')) ?>">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            <input id="search-input" type="search" placeholder="<?= h(tr('Mascota, veterinaria, campaña o zona')) ?>" aria-label="<?= h(tr('Mascota, veterinaria, campaña o zona')) ?>" autocomplete="off">
        </div>
        <?php if ($dbError): ?>
            <p id="map-data-error" class="map-notice" role="status"><?= h(tr('No se pudieron cargar los reportes. Intenta recargar la página.')) ?></p>
        <?php endif; ?>
        <p id="no-cards-notice" class="map-notice" role="status" hidden></p>
        <p id="map-library-status" class="map-notice" role="status" hidden><?= h(tr('El mapa no pudo cargar. Intenta recargar la página.')) ?></p>
    </div>

    <div class="map-actions">
        <details id="map-filter-picker" class="map-action-picker" name="map-controls">
            <summary title="<?= h(tr('Filtros')) ?>" aria-label="<?= h(tr('Filtros del mapa')) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">tune</span>
                <span id="map-filter-count" class="map-filter-count" aria-hidden="true" hidden></span>
            </summary>
            <div class="map-action-panel map-filter-panel" role="group" aria-labelledby="map-filter-title">
                <div class="map-filter-heading">
                    <h2 id="map-filter-title"><?= h(tr('Filtros')) ?></h2>
                    <button id="reset-map-filters" type="button" hidden><?= h(tr('Limpiar')) ?></button>
                </div>
                <fieldset>
                    <legend><?= h(tr('Mostrar')) ?></legend>
                    <div class="map-type-filters">
                        <button type="button" data-type="" aria-pressed="true"><?= h(tr('Todos')) ?></button>
                        <button type="button" data-type="perdida" aria-pressed="false"><?= h(tr('Perdidas')) ?></button>
                        <button type="button" data-type="encontrada" aria-pressed="false"><?= h(tr('Encontradas')) ?></button>
                        <button type="button" data-type="campanas" aria-pressed="false"><?= h(tr('Campañas')) ?></button>
                        <button type="button" data-type="veterinarias" aria-pressed="false"><?= h(tr('Veterinarias')) ?></button>
                    </div>
                </fieldset>
                <label for="species-filter"><?= h(tr('Especie del reporte')) ?></label>
                <select id="species-filter">
                    <option value=""><?= h(tr('Todas las especies')) ?></option>
                    <option value="perro"><?= h(tr('Perros')) ?></option>
                    <option value="gato"><?= h(tr('Gatos')) ?></option>
                    <option value="otro"><?= h(tr('Otros')) ?></option>
                </select>
                <label for="district-filter"><?= h(tr('Distrito o zona')) ?></label>
                <select id="district-filter">
                    <option value=""><?= h(tr('Todas las zonas')) ?></option>
                    <option value="wanchaq">Wanchaq</option>
                    <option value="sebastián">San Sebastián</option>
                    <option value="santiago">Santiago</option>
                    <option value="jerónimo">San Jerónimo</option>
                    <option value="cusco">Cusco Centro</option>
                </select>
                <?php if ($campaigns): ?>
                    <label for="sector-filter"><?= h(tr('Sector de campaña')) ?></label>
                    <select id="sector-filter"><option value=""><?= h(tr('Todos los sectores')) ?></option></select>
                <?php endif; ?>
            </div>
        </details>
        <button type="button" onclick="locateUserGPS()" title="<?= h(tr('Mi ubicación')) ?>" aria-label="<?= h(tr('Mi ubicación')) ?>">
            <span class="material-symbols-outlined" aria-hidden="true">my_location</span>
        </button>
        <button type="button" onclick="centerCusco()" title="<?= h(tr('Centrar en Cusco')) ?>" aria-label="<?= h(tr('Centrar en Cusco')) ?>">
            <span class="material-symbols-outlined" aria-hidden="true">filter_center_focus</span>
        </button>
        <details class="map-action-picker" name="map-controls">
            <summary title="<?= h(tr('Estilo del mapa')) ?>" aria-label="<?= h(tr('Estilo del mapa')) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">layers</span>
            </summary>
            <div class="map-action-panel map-style-options" role="group" aria-label="<?= h(tr('Estilos del mapa')) ?>">
                <button type="button" data-map-view="positron" aria-pressed="false"><i class="map-style-swatch light"></i> <?= h(tr('Claro')) ?></button>
                <button type="button" data-map-view="dark" aria-pressed="false"><i class="map-style-swatch dark"></i> <?= h(tr('Nocturno')) ?></button>
                <button type="button" data-map-view="streets" aria-pressed="true"><i class="map-style-swatch streets"></i> <?= h(tr('Clásico')) ?></button>
                <p id="map-view-status" class="map-style-status" role="status" hidden></p>
            </div>
        </details>
    </div>

    <?php if ($reports || $campaigns || $clinics): ?>
        <section id="map-results" class="map-results" aria-label="<?= h(tr('Resultados visibles en el mapa')) ?>">
            <div class="map-results-heading">
                <h1 id="map-results-count" aria-live="polite"><?= h(tr('Resultados del mapa')) ?></h1>
                <div class="map-results-navigation">
                    <button type="button" id="previous-report" aria-label="<?= h(tr('Resultados anteriores')) ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                    </button>
                    <button type="button" id="next-report" aria-label="<?= h(tr('Más resultados')) ?>">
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
                                <?= h(tr($r['tipo'] === 'perdida' ? 'Perdida' : 'Encontrada')) ?>
                            </span>
                            <h2><?= h($r['nombre'] ?: 'Mascota sin nombre') ?></h2>
                            <p><?= h($r['direccion_referencia']) ?></p>
                            <div class="map-report-links">
                                <button type="button" onclick="focusPet(<?= (int) $r['id'] ?>)"
                                    <?= !isset($r['latitud'], $r['longitud']) ? 'disabled' : '' ?>><?= h(tr('Ubicar')) ?></button>
                                <a href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>">Ficha →</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php foreach ($clinics as $v): ?>
                    <article class="map-report-card clinic-card" data-clinic-id="<?= (int)$v['id'] ?>">
                        <?php if ($v['logo']): ?>
                            <img src="<?= h(url($v['logo'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="map-campaign-thumbnail material-symbols-outlined" aria-hidden="true">local_hospital</span>
                        <?php endif; ?>
                        <div class="map-report-info">
                            <span class="map-report-state"><?= h(tr('Veterinaria')) ?></span>
                            <h2><?= h($v['nombre']) ?></h2>
                            <p><?= h(implode(', ',array_filter([$v['direccion'], $v['distrito']]))) ?></p>
                            <div class="map-report-links">
                                <button type="button" onclick="focusClinic(<?= (int)$v['id'] ?>)"><?= h(tr('Ubicar')) ?></button>
                                <?php if ($v['whatsapp']): ?>
                                    <a href="https://wa.me/<?= h($v['whatsapp']) ?>" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php foreach ($campaigns as $sede): ?>
                    <article class="map-report-card map-campaign-card" data-campaign-id="<?= (int) $sede['id'] ?>">
                        <?php if ($sede['afiche']): ?>
                            <img src="<?= h(url($sede['afiche'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="map-campaign-thumbnail material-symbols-outlined" aria-hidden="true">vaccines</span>
                        <?php endif; ?>
                        <div class="map-report-info">
                            <span class="map-report-state campaign">Campaña</span>
                            <h2><?= h($sede['titulo']) ?></h2>
                            <p><?= h($sede['lugar'] . ' · ' . $sede['sector']) ?></p>
                            <p><?= h(horario_sede_campana($sede)) ?></p>
                            <div class="map-report-links">
                                <button type="button" onclick="focusCampaign(<?= (int) $sede['id'] ?>)"><?= h(tr('Ubicar')) ?></button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/partials/mapa-scripts.php'; ?>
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
const clinicPoints = <?= json_encode(array_map(static fn($v) => [
    'whatsapp' => $v['whatsapp'],
    'id' => (int)$v['id'], 'name' => $v['nombre'], 'district' => $v['distrito'], 'address' => $v['direccion'],
    'logo' => $v['logo'] ? url($v['logo']) : null, 'lat' => (float)$v['latitud'], 'lng' => (float)$v['longitud']
], $clinics), JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const campaignPoints = <?= json_encode(array_map(static fn ($sede) => [
    'id' => (int) $sede['id'],
    'title' => $sede['titulo'],
    'organizer' => $sede['organizador'],
    'services' => $sede['servicios'],
    'district' => $sede['distrito'],
    'sector' => $sede['sector'],
    'venue' => $sede['lugar'],
    'schedule' => horario_sede_campana($sede),
    'endsAt' => (new DateTimeImmutable($sede['fin'], new DateTimeZone('America/Lima')))->getTimestamp() * 1000,
    'lat' => (float) $sede['latitud'],
    'lng' => (float) $sede['longitud'],
    'poster' => $sede['afiche'] ? url($sede['afiche']) : null,
], $campaigns), JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

const mapText = <?= json_encode(array_map('tr', [
    'lost' => 'Se busca',
    'found' => 'Encontrada',
    'report' => 'reporte',
    'reports' => 'reportes',
    'venue' => 'sede de campaña',
    'clinic' => 'Veterinaria',
    'clinics' => 'Veterinarias',
    'directions' => 'Cómo llegar',
    'whatsapp' => 'Abrir WhatsApp',
    'venues' => 'sedes de campaña',
    'noResults' => 'No hay resultados para esta búsqueda.',
    'noVenues' => 'No hay sedes de campaña para esta búsqueda.',
    'filters' => 'Filtros del mapa',
    'oneFilter' => '1 filtro activo',
    'activeFilters' => '{n} filtros activos',
]), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
const cuscoCenter = petLocateMapCenter;
const isMobile = window.innerWidth < 768;
const initialZoom = isMobile ? 12 : 13;

const map = L.map('map', {
    zoomControl: false,
    minZoom: 1
}).setView(cuscoCenter, initialZoom);

if (!isMobile) {
    L.control.zoom({ position: 'bottomright' }).addTo(map);
}

configurePetLocateMap(map);

const markersLayer = L.layerGroup().addTo(map);
const markersMap = new Map();
const campaignMarkers = new Map();
const clinicMarkers = new Map();
let currentType = '';
let currentSpecies = '';
let currentDistrict = '';
let currentSector = '';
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
    const badgeText = isLost ? mapText.lost : mapText.found;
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
                    <span><?= h(tr('Ver ficha del reporte')) ?></span> →
                </a>
            </div>
        </div>
    `;
}

function normalizeSearch(value) {
    return (value || '').toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
}

function campaignPopup(sede, marker) {
    const directions = new URL('https://www.google.com/maps/dir/');
    directions.searchParams.set('api', '1');
    directions.searchParams.set('destination', `${sede.lat},${sede.lng}`);

    const { x: width, y: height } = map.getSize();
    const toolbar = document.querySelector('.map-toolbar');
    const results = document.getElementById('map-results');
    const top = toolbar.offsetTop + toolbar.offsetHeight + 10;
    const bottom = results?.getClientRects().length ? height - results.offsetTop + 8 : 18;
    const popupWidth = Math.min(304, width - 76);
    const popupHeight = Math.max(115, Math.min(360, height - top - bottom - 48));
    const popup = marker.getPopup();
    popup.options.autoPanPaddingTopLeft = [12, top];
    popup.options.autoPanPaddingBottomRight = [58, bottom];

    return `
        <div class="map-campaign-popup" style="--campaign-width:${popupWidth}px; --campaign-height:${popupHeight}px">
            <div class="map-campaign-body">
                <header class="map-campaign-heading">
                    <span class="map-campaign-label">Campaña veterinaria</span>
                    <h4>${escapeHtml(sede.title)}</h4>
                    <p>${escapeHtml(sede.organizer)}</p>
                </header>
                <div class="map-campaign-details">
                    <div class="map-campaign-detail">
                        <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                        <div><strong>${escapeHtml(sede.venue)}</strong><p>${escapeHtml(sede.sector)} · ${escapeHtml(sede.district)}</p></div>
                    </div>
                    <div class="map-campaign-detail">
                        <span class="material-symbols-outlined" aria-hidden="true">calendar_today</span>
                        <div><strong>${escapeHtml(sede.schedule)}</strong><p><?= h(tr('Hora de Perú')) ?></p></div>
                    </div>
                </div>
                <p class="map-campaign-services">${escapeHtml(sede.services)}</p>
            </div>
            <footer class="map-campaign-links">
                <a class="map-campaign-directions" href="${escapeHtml(directions.href)}" target="_blank" rel="noopener">Cómo llegar ↗</a>
                ${sede.poster ? `<a href="${escapeHtml(sede.poster)}" target="_blank" rel="noopener">Ver afiche ↗</a>` : ''}
            </footer>
        </div>
    `;
}

function campaignMatchesDistrict(sede, district) {
    return normalizeSearch(sede.district).trim().includes(district);
}

function renderCampaignMarkers() {
    campaignMarkers.clear();
    if (currentType && currentType !== 'campanas') return;

    const now = Date.now();
    const icon = L.divIcon({
        className: 'map-campaign-pin',
        html: '<span class="map-campaign-pin-icon material-symbols-outlined" aria-hidden="true">vaccines</span>',
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -24]
    });
    for (const sede of campaignPoints) {
        if (sede.endsAt <= now || !campaignMatchesDistrict(sede, currentDistrict)) continue;
        if (currentSector && normalizeSearch(sede.sector).trim() !== currentSector) continue;
        const fields = [sede.title, sede.organizer, sede.services, sede.venue, sede.district, sede.sector];
        if (currentQuery && !fields.some(field => normalizeSearch(field).includes(currentQuery))) continue;
        const marker = L.marker([sede.lat, sede.lng], {
            icon, title: `${sede.title} · ${sede.venue}`, riseOnHover: true
        });
        marker.bindPopup(() => campaignPopup(sede, marker), { className: 'campaign-leaflet-popup', maxWidth: 305 });
        marker.on('click', () => highlightCard(sede.id, true));
        marker.addTo(markersLayer);
        campaignMarkers.set(sede.id, marker);
    }
}

function renderClinicMarkers() {
    clinicMarkers.clear();
    if ((currentType && currentType !== 'veterinarias') || currentSector || currentSpecies) return;
    for (const v of clinicPoints) {
        const address = [v.address,v.district].filter(Boolean).join(', ');
        if (!normalizeSearch(address).includes(currentDistrict)) continue;
        if (!normalizeSearch([v.name,address,mapText.clinic].join(' ')).includes(currentQuery)) continue;
        const logo = v.logo ? '<img alt="" src="' + escapeHtml(v.logo) + '">'
            : '<span class="material-symbols-outlined">local_hospital</span>';
        const icon = L.divIcon({className:'clinic-marker', html:'<div>'+logo+'</div>',
            iconSize:[42,50], iconAnchor:[21,49], popupAnchor:[0,-45]});
        const pin = L.marker([v.lat,v.lng], {icon, title:v.name, riseOnHover:true});
        const route = 'https://www.google.com/maps/dir/?api=1&destination=' + v.lat + ',' + v.lng;
        const contact = v.whatsapp
            ? '<span>+' + escapeHtml(v.whatsapp) + '</span><a class="clinic-chat" target="_blank" rel="noopener noreferrer" href="https://wa.me/' +
                encodeURIComponent(v.whatsapp) + '">' + escapeHtml(mapText.whatsapp) + ' ↗</a>'
            : '';
        pin.bindPopup('<div class="clinic-popup">'+logo+'<small>'+escapeHtml(mapText.clinic)+'</small><strong>'+
            escapeHtml(v.name)+'</strong><span>'+escapeHtml(address)+'</span>'+contact+'<a target="_blank" rel="noopener noreferrer" href="'+
            route+'">'+escapeHtml(mapText.directions)+' ↗</a></div>');
        pin.on('click', () => highlightCard(v.id, 'clinic'));
        pin.addTo(markersLayer);
        clinicMarkers.set(v.id, pin);
    }
}

function focusClinic(id) {
    focusMapMarker(id, clinicMarkers, 'clinic');
}

function renderMapAndList() {
    markersLayer.clearLayers();
    markersMap.clear();

    const filtered = rawPoints.filter(p => {
        if (currentSector) return false;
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
            title: `${p.nombre} · ${p.tipo === 'perdida' ? mapText.lost : mapText.found}`,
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

    renderCampaignMarkers();
    renderClinicMarkers();

    document.querySelectorAll('.map-report-card').forEach(card => {
        card.hidden = card.dataset.clinicId ? !clinicMarkers.has(Number(card.dataset.clinicId)) : card.dataset.campaignId
            ? !campaignMarkers.has(Number(card.dataset.campaignId))
            : !activeIds.has(Number(card.dataset.id));
        card.classList.remove('active-card');
    });

    const results = document.getElementById('map-results');
    const count = document.getElementById('map-results-count');
    const noResults = document.getElementById('no-cards-notice');
    const campaignCount = campaignMarkers.size;
    const hasResults = filtered.length > 0 || campaignCount > 0 || clinicMarkers.size > 0;
    if (results) {
        results.hidden = !hasResults;
        results.classList.toggle('campaign-results', ['campanas','veterinarias'].includes(currentType) || Boolean(currentSector));
    }
    if (count) {
        const labels = [];
        if (clinicMarkers.size) labels.push(clinicMarkers.size + ' ' + (clinicMarkers.size === 1 ? mapText.clinic : mapText.clinics));
        if (filtered.length) labels.push(`${filtered.length} ${filtered.length === 1 ? mapText.report : mapText.reports}`);
        if (campaignCount) labels.push(`${campaignCount} ${campaignCount === 1 ? mapText.venue : mapText.venues}`);
        count.textContent = labels.join(' · ');
    }
    if (noResults) {
        noResults.hidden = hasResults || Boolean(document.getElementById('map-data-error'));
        noResults.textContent = currentType === 'campanas' || currentSector
            ? mapText.noVenues
            : mapText.noResults;
    }
    const list = document.getElementById('map-report-list');
    if (list) list.scrollLeft = 0;
    refreshReportNavigation();
}

function focusPet(id) {
    focusMapMarker(id, markersMap, false);
}

function focusCampaign(id) {
    focusMapMarker(id, campaignMarkers, true);
}

function focusMapMarker(id, markers, campaign) {
    const marker = markers.get(id);
    if (!marker) return;

    const { lat, lng } = marker.getLatLng();
    const offsetLat = window.innerWidth < 768 ? lat - 0.0035 : lat;
    map.flyTo([offsetLat, lng], 15, { animate: true, duration: 0.7 });

    setTimeout(() => {
        if (markers.get(id) === marker) marker.openPopup();
    }, 750);

    highlightCard(id, campaign);
}

function highlightCard(id, campaign = false) {
    const field = campaign === 'clinic' ? 'clinicId' : campaign ? 'campaignId' : 'id';
    let active;
    document.querySelectorAll('.map-report-card').forEach(card => {
        const matches = Number(card.dataset[field]) === id;
        card.classList.toggle('active-card', matches);
        if (matches) active = card;
    });
    active?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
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
    const sector = document.getElementById('sector-filter');
    const typeButtons = document.querySelectorAll('[data-type]');
    const reportList = document.getElementById('map-report-list');
    const filterPicker = document.getElementById('map-filter-picker');
    const filterSummary = filterPicker.querySelector('summary');
    const filterCount = document.getElementById('map-filter-count');
    const resetFilters = document.getElementById('reset-map-filters');
    const params = new URLSearchParams(window.location.search);
    if (['campanas','veterinarias'].includes(params.get('mostrar'))) currentType = params.get('mostrar');

    function addCampaignDistricts() {
        const names = [...new Set([...campaignPoints, ...clinicPoints].map(sede => sede.district).filter(Boolean))];
        names.sort((a, b) => a.localeCompare(b, 'es'));
        for (const name of names) {
            const value = normalizeSearch(name).trim();
            const exists = Array.from(district.options).some(option => option.value && value.includes(normalizeSearch(option.value)));
            if (!exists) district.add(new Option(name, value));
        }
    }

    function updateSectors() {
        if (!sector) return;
        const selection = currentType && currentType !== 'campanas' ? '' : sector.value;
        const options = new Map();
        for (const sede of campaignPoints) {
            if (sede.endsAt > Date.now() && campaignMatchesDistrict(sede, currentDistrict)) {
                options.set(normalizeSearch(sede.sector).trim(), sede.sector);
            }
        }
        sector.replaceChildren(new Option('Todos los sectores', ''));
        [...options].sort(([, a], [, b]) => a.localeCompare(b, 'es')).forEach(([value, label]) => {
            sector.add(new Option(label, value));
        });
        sector.disabled = Boolean(currentType && currentType !== 'campanas') || options.size === 0;
        sector.value = options.has(selection) ? selection : '';
        currentSector = sector.value;
    }

    function fitCampaigns() {
        const points = currentType === 'veterinarias' ? clinicMarkers : campaignMarkers;
        if (!points.size) return;
        const bounds = L.latLngBounds(Array.from(points.values(), marker => marker.getLatLng()));
        map.fitBounds(bounds, { maxZoom: 15, paddingTopLeft: [42, 80], paddingBottomRight: [42, 100] });
    }

    function applyFilters() {
        species.disabled = ['campanas','veterinarias'].includes(currentType);
        currentSpecies = species.disabled ? '' : species.value;
        currentDistrict = normalizeSearch(district.value);
        updateSectors();
        typeButtons.forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.type === currentType));
        });

        const count = [currentType, currentSpecies, currentDistrict, currentSector].filter(Boolean).length;
        filterCount.textContent = count;
        filterCount.hidden = count === 0;
        resetFilters.hidden = count === 0;
        const activeLabel = count === 1 ? mapText.oneFilter : mapText.activeFilters.replace('{n}', count);
        filterSummary.setAttribute('aria-label', count ? `${mapText.filters}, ${activeLabel}` : mapText.filters);
        renderMapAndList();
        if (currentType === 'veterinarias') fitCampaigns();
    }

    function scheduleCampaignExpiry() {
        const now = Date.now();
        const next = campaignPoints.reduce((earliest, sede) => sede.endsAt > now ? Math.min(earliest, sede.endsAt) : earliest, Infinity);
        if (next !== Infinity) {
            setTimeout(() => {
                applyFilters();
                scheduleCampaignExpiry();
            }, Math.min(next - now + 50, 2147483647));
        }
    }

    search.addEventListener('input', () => {
        currentQuery = normalizeSearch(search.value.trim());
        renderMapAndList();
    });
    search.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || markersMap.size + campaignMarkers.size + clinicMarkers.size !== 1) return;
        if (clinicMarkers.size) return focusClinic(clinicMarkers.keys().next().value);
        if (markersMap.size) focusPet(markersMap.keys().next().value);
        else focusCampaign(campaignMarkers.keys().next().value);
    });
    species.addEventListener('change', applyFilters);
    district.addEventListener('change', () => {
        applyFilters();
        if (currentType === 'campanas' || currentSector) fitCampaigns();
    });
    sector?.addEventListener('change', () => {
        applyFilters();
        if (currentType === 'campanas' || currentSector) fitCampaigns();
    });
    typeButtons.forEach(button => {
        button.addEventListener('click', () => {
            currentType = button.dataset.type;
            applyFilters();
            if (currentType === 'campanas') fitCampaigns();
        });
    });
    resetFilters.addEventListener('click', () => {
        currentType = '';
        species.value = '';
        district.value = '';
        if (sector) sector.value = '';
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

    addCampaignDistricts();
    applyFilters();
    scheduleCampaignExpiry();
    if (currentType === 'campanas') fitCampaigns();
    const requestedId = Number(params.get('reporte'));
    if (currentType === 'veterinarias') focusClinic(Number(params.get('clinica')));
    if (markersMap.has(requestedId)) focusPet(requestedId);
});
</script>

</body>
</html>
