<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/alertas-zona.php';
require_login();

$tipo = ($_GET['tipo'] ?? $_POST['tipo'] ?? 'perdida') === 'encontrada' ? 'encontrada' : 'perdida';
$error = '';
$contactPhone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $contactPhone = trim((string) filter_input(INPUT_POST, 'telefono'));
    $archivosGuardados = [];

    try {
        $pdo = db();
        $lim = (int) ($config['max_reports_per_day'] ?? 5);

        $s = $pdo->prepare('SELECT COUNT(*) FROM reportes WHERE usuario_id=? AND creado_en>=CURDATE()');
        $s->execute([logged_user()['id']]);

        if ((int) $s->fetchColumn() >= $lim) {
            throw new RuntimeException('Alcanzaste el límite diario de reportes.');
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = preg_replace('/[\s().-]+/', '', $contactPhone);

        if (!preg_match('/^\+?[0-9]{8,15}$/', $telefono)) {
            throw new RuntimeException('Ingresa un teléfono válido (8 a 15 dígitos, puede incluir +).');
        }

        $lat = filter_var($_POST['latitud'] ?? '', FILTER_VALIDATE_FLOAT);
        $lng = filter_var($_POST['longitud'] ?? '', FILTER_VALIDATE_FLOAT);

        if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new RuntimeException('Marca una ubicación válida en el mapa.');
        }

        if (empty($_FILES['fotos']['name'][0])) {
            throw new RuntimeException('Debes subir al menos una foto.');
        }

        if (count(array_filter($_FILES['fotos']['name'])) > 3) {
            throw new RuntimeException('Puedes subir hasta 3 fotos.');
        }

        $pdo->beginTransaction();

        $s = $pdo->prepare("INSERT INTO reportes(usuario_id, tipo, nombre, especie, color, patron, pelo, orejas,
                                                descripcion, fecha_evento, latitud, longitud, direccion_referencia,
                                                contacto_nombre, contacto_telefono, contacto_correo, estado, atributos_json)
                            VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo', ?)");

        $attrs = [
            'especie' => $_POST['especie'] ?? '',
            'color' => $_POST['color'] ?? '',
            'patron' => $_POST['patron'] ?? '',
            'pelo' => $_POST['pelo'] ?? '',
            'orejas' => $_POST['orejas'] ?? ''
        ];

        $s->execute([
            logged_user()['id'],
            $tipo,
            $nombre,
            $attrs['especie'],
            $attrs['color'],
            $attrs['patron'],
            $attrs['pelo'],
            $attrs['orejas'],
            trim($_POST['descripcion'] ?? ''),
            $_POST['fecha_evento'] ?? date('Y-m-d'),
            $lat,
            $lng,
            trim($_POST['direccion_referencia'] ?? ''),
            trim($_POST['contacto_nombre'] ?? logged_user()['nombre']),
            $telefono,
            trim($_POST['contacto_correo'] ?? logged_user()['correo']),
            json_encode($attrs, JSON_UNESCAPED_UNICODE)
        ]);

        $id = (int) $pdo->lastInsertId();

        foreach ($_FILES['fotos']['tmp_name'] as $i => $tmp) {
            if (!$_FILES['fotos']['name'][$i]) {
                continue;
            }

            $file = [
                'tmp_name' => $tmp,
                'error' => $_FILES['fotos']['error'][$i],
                'size' => $_FILES['fotos']['size'][$i]
            ];
            $path = store_image($file);
            $archivosGuardados[] = $path;
            $embedding = null;

            $aiBase = rtrim($config['ai_url'] ?? '', '/');
            if ($aiBase !== '' && function_exists('curl_init')) {
                $absolute = rtrim($config['upload_dir'], '/') . '/' . basename($path);
                $mime = @mime_content_type($absolute) ?: 'image/jpeg';
                $ch = curl_init($aiBase . '/embedding');
                $headers = [];

                if (!empty($config['ai_api_key'])) {
                    $headers[] = 'Authorization: Bearer ' . $config['ai_api_key'];
                }

                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_POSTFIELDS => ['file' => new CURLFile($absolute, $mime, 'foto.jpg')],
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT => 20
                ]);

                $raw = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($raw !== false && $status >= 200 && $status < 300) {
                    $decoded = json_decode($raw, true);
                    if (isset($decoded['embedding']) && is_array($decoded['embedding']) && count($decoded['embedding']) === 512) {
                        $embedding = json_encode($decoded['embedding']);
                    }
                }
            }

            $pdo->prepare('INSERT INTO fotos(reporte_id, archivo, embedding) VALUES(?, ?, ?)')->execute([$id, $path, $embedding]);
        }

        avisar_zona_del_reporte($pdo, $id);
        $pdo->commit();
        header('Location: ' . url('detalle.php?id=' . $id . '&publicado=1'));
        exit;

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($archivosGuardados as $archivoGuardado) {
            $archivoLocal = local_upload_path($archivoGuardado);
            if ($archivoLocal !== null) {
                unlink($archivoLocal);
            }
        }
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
        }
        $error = $e instanceof RuntimeException && !($e instanceof PDOException)
            ? $e->getMessage()
            : 'No se pudo guardar. Verifica que instalaste database/schema.sql y que la configuración es correcta.';
    }
} else {
    try {
        $phoneQuery = db()->prepare('SELECT telefono FROM usuarios WHERE id = ?');
        $phoneQuery->execute([logged_user()['id']]);
        $contactPhone = (string) $phoneQuery->fetchColumn();
    } catch (PDOException $e) {
        // El teléfono puede ingresarse a mano si el perfil no está disponible.
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportar mascota</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/forms.css')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/reportar.css?v=20261123-encabezado')) ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@5.6.0/dist/maplibre-gl.css">
    <link rel="stylesheet" href="<?= h(url('assets/pages/mapa-base.css')) ?>">
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap report-page">
    <form method="post" enctype="multipart/form-data" class="form-layout" id="report-form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="tipo" value="<?= h($tipo) ?>">

        <section class="form-card">
            <header class="report-intro">
                <div class="page-title report-page-title">
                    <div class="report-title-icon" aria-hidden="true"><?= $tipo === 'perdida' ? '🔎' : '🐾' ?></div>
                    <div class="report-title-copy">
                        <span class="eyebrow"><?= $tipo === 'perdida' ? 'AYÚDANOS A ENCONTRARLA' : 'GRACIAS POR AYUDAR' ?></span>
                        <h1><?= $tipo === 'perdida' ? 'Reportar mascota perdida' : 'Reportar mascota encontrada' ?></h1>
                        <p class="sub">Completa los datos y la comunidad podrá ayudarte.</p>
                    </div>
                </div>

                <nav class="report-section-nav" aria-label="Secciones del formulario">
                    <a href="#report-details"><span aria-hidden="true">01</span> Fotos</a>
                    <a href="#report-characteristics"><span aria-hidden="true">02</span> Datos</a>
                    <a href="#report-location"><span aria-hidden="true">03</span> Ubicación</a>
                </nav>
            </header>

            <?php if ($error): ?>
                <div class="alert error" role="alert"><?= h($error) ?></div>
            <?php endif; ?>

            <h2 id="report-details" class="step-heading"><span class="step-number">01</span><span>Foto de la mascota</span></h2>
            <p class="sub">Hasta 3 imágenes, máximo 8 MB cada una. El análisis es una sugerencia.</p>

            <div class="field">
                <label for="fotos">Fotos de la mascota *</label>
                <label class="photo-picker" for="fotos">
                    <span class="photo-picker-icon" aria-hidden="true">📷</span>
                    <span><strong>Tomar o elegir fotos</strong><small>JPG, PNG o WEBP · hasta 3 fotos de 8 MB</small></span>
                    <span class="photo-picker-action">Elegir</span>
                </label>
                <input class="visually-hidden-file" type="file" id="fotos" name="fotos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
                <img id="preview" class="preview hide report-preview" alt="Vista previa de la primera foto">
            </div>

            <button type="button" id="analyze" class="btn-light analyze-button report-analyze"><span aria-hidden="true">✨</span> Analizar primera foto</button>
            <span id="analysis-status" class="sub" role="status" aria-live="polite"></span>

            <h2 id="report-characteristics" class="step-heading step-gap"><span class="step-number">02</span><span>Características</span></h2>
            <p class="sub">Los campos verdes se detectaron automáticamente y puedes corregirlos.</p>

            <div class="form-grid report-characteristics-grid">
                <div class="field">
                    <label for="especie">Especie *</label>
                    <select name="especie" id="especie" required>
                        <option value="">Selecciona</option>
                        <option>Perro</option>
                        <option>Gato</option>
                        <option>Otro</option>
                    </select>
                </div>

                <div class="field">
                    <label for="color">Color *</label>
                    <select name="color" id="color" required>
                        <option value="">Selecciona</option>
                        <option>Negro</option>
                        <option>Blanco</option>
                        <option>Marrón</option>
                        <option>Gris</option>
                        <option>Canela</option>
                        <option>Crema</option>
                        <option>Mixto</option>
                        <option>Otro</option>
                    </select>
                </div>

                <div class="field">
                    <label for="patron">Patrón</label>
                    <select name="patron" id="patron">
                        <option value="">No sé</option>
                        <option value="liso">Liso</option>
                        <option value="manchas">Manchas</option>
                        <option value="rayado">Rayado</option>
                        <option value="bicolor">Bicolor</option>
                    </select>
                </div>

                <div class="field">
                    <label for="pelo">Tipo de pelo</label>
                    <select name="pelo" id="pelo">
                        <option value="">No sé</option>
                        <option>corto</option>
                        <option>medio</option>
                        <option>largo</option>
                        <option>sin pelo</option>
                    </select>
                </div>

                <div class="field full">
                    <label for="orejas">Orejas</label>
                    <select name="orejas" id="orejas">
                        <option value="">No sé</option>
                        <option>erguidas</option>
                        <option>caídas</option>
                        <option>semicaídas</option>
                        <option>redondeadas</option>
                    </select>
                </div>
            </div>

            <h2 class="step-heading step-gap"><span class="step-number">03</span><span>Datos del reporte</span></h2>

            <div class="form-grid">
                <div class="field full">
                    <label for="nombre">Nombre de la mascota <?= $tipo === 'encontrada' ? '(si se conoce)' : '*' ?></label>
                    <input id="nombre" name="nombre" maxlength="100" <?= $tipo === 'perdida' ? 'required' : '' ?> placeholder="<?= $tipo === 'perdida' ? 'Ej. Luna' : 'Nombre, si lo conoces' ?>">
                </div>

                <div class="field full">
                    <label for="descripcion">Descripción adicional (opcional)</label>
                    <textarea id="descripcion" name="descripcion" maxlength="2000" placeholder="Tamaño, collar, señas particulares..."></textarea>
                </div>

                <div class="field">
                    <label for="fecha_evento">Fecha de <?= $tipo === 'perdida' ? 'pérdida' : 'hallazgo' ?> *</label>
                    <input id="fecha_evento" type="date" name="fecha_evento" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="field">
                    <label for="direccion_referencia">Zona o referencia *</label>
                    <input id="direccion_referencia" name="direccion_referencia" required placeholder="Ej. Wanchaq, cerca al mercado">
                </div>

                <div class="field">
                    <label for="contacto_nombre">Tu nombre *</label>
                    <input id="contacto_nombre" name="contacto_nombre" value="<?= h(logged_user()['nombre']) ?>" required>
                </div>

                <div class="field">
                    <label for="telefono">Teléfono / WhatsApp *</label>
                    <input id="telefono" type="tel" autocomplete="tel" name="telefono" inputmode="tel" maxlength="25" value="<?= h($contactPhone) ?>" required placeholder="+51987654321">
                </div>

                <div class="field full">
                    <label for="contacto_correo">Correo de contacto *</label>
                    <input id="contacto_correo" type="email" name="contacto_correo" value="<?= h(logged_user()['correo']) ?>" required>
                </div>
            </div>

            <p class="sub">Tu teléfono y correo se mantienen privados y solo se revelan al pulsar Contactar.</p>


        </section>

        <aside class="form-card" id="report-location">
            <h2 class="step-heading"><span class="step-number map-step-number">04</span><span>Ubicación</span></h2>
            <p class="sub">Toca o haz clic en el mapa para señalar una zona cercana.</p>

            <div id="report-map" class="map report-map-canvas petlocate-map" role="region" aria-label="Seleccionar ubicación"></div>

            <p id="map-view-status" class="sub" role="status" hidden></p>
            <div class="card-actions">
                <button type="button" id="geolocate" class="btn-light">◎ Usar mi ubicación</button>
                <span id="coords" class="sub" role="status">Selecciona un punto del mapa.</span>
            </div>

            <input type="hidden" name="latitud" id="latitud" required>
            <input type="hidden" name="longitud" id="longitud" required>

            <div class="notice report-location-notice">
                La ubicación es obligatoria para ayudar a encontrar coincidencias. Marca un lugar público cercano, no necesariamente la dirección exacta de tu vivienda.
            </div>
        </aside>
        <div class="report-submit-bar">
            <p>¿Todo listo?<small>Revisa la foto, los datos y la ubicación antes de publicar.</small></p>
            <button type="submit" class="publish-button"><span>Publicar reporte</span><span aria-hidden="true">→</span></button>
        </div>
    </form>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= h(url('assets/pages/mapa-estilos.js?v=20261123-compartido')) ?>"></script>
<script>
function initReportLocation() {
    const coords = document.getElementById('coords');
    const geolocate = document.getElementById('geolocate');

    if (!window.L) {
        coords.textContent = 'No se pudo cargar el mapa. Recarga la página para intentarlo de nuevo.';
        geolocate.disabled = true;
        return;
    }

    const map = L.map('report-map').setView([-13.53195, -71.96746], 13);
    configurePetLocateMap(map);

    const latitude = document.getElementById('latitud');
    const longitude = document.getElementById('longitud');
    let marker = null;

    function setPoint(lat, lng) {
        latitude.value = lat.toFixed(7);
        longitude.value = lng.toFixed(7);
        coords.textContent = `Ubicación seleccionada: ${lat.toFixed(5)}, ${lng.toFixed(5)}`;

        if (marker) {
            marker.setLatLng([lat, lng]);
            return;
        }

        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', () => {
            const point = marker.getLatLng();
            setPoint(point.lat, point.lng);
        });
    }

    map.on('click', e => setPoint(e.latlng.lat, e.latlng.lng));
    window.addEventListener('resize', () => map.invalidateSize());

    geolocate.addEventListener('click', () => {
        if (!navigator.geolocation) {
            coords.textContent = 'Tu navegador no permite geolocalización. Marca el mapa manualmente.';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            ({ coords: { latitude: lat, longitude: lng } }) => {
                map.setView([lat, lng], 16);
                setPoint(lat, lng);
            },
            () => {
                coords.textContent = 'No pudimos acceder a tu ubicación. Marca el mapa manualmente.';
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    });
}

initReportLocation();

const photo = document.querySelector('#fotos');
const preview = document.querySelector('#preview');
const status = document.querySelector('#analysis-status');

photo.addEventListener('change', () => {
    if (photo.files[0]) {
        preview.src = URL.createObjectURL(photo.files[0]);
        preview.classList.remove('hide');
        if (photo.files.length > 3) {
            status.textContent = 'Puedes publicar hasta 3 fotos. Se analizará la primera.';
        } else {
            status.textContent = 'Foto lista. Analizaremos la primera imagen seleccionada.';
        }
    } else {
        preview.classList.add('hide');
        status.textContent = '';
    }
});

const analyzeButton = document.querySelector('#analyze');
analyzeButton.addEventListener('click', async () => {
    if (!photo.files[0]) {
        status.textContent = 'Primero selecciona una foto.';
        photo.focus();
        return;
    }

    analyzeButton.disabled = true;
    status.textContent = 'Analizando la primera foto…';
    const fd = new FormData();
    fd.append('foto', photo.files[0]);

    try {
        const res = await fetch('analizar.php', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();

        if (!data.ok) {
            throw new Error(data.error || 'No se pudo analizar');
        }

        const a = data.atributos || {};

        ['especie', 'color', 'patron', 'pelo', 'orejas'].forEach(k => {
            const item = a[k];
            if (!item) return;

            const val = typeof item === 'object' ? item.valor : item;
            const confidence = typeof item === 'object' ? Number(item.confianza || 0) : 0;

            if (val && (!confidence || confidence >= 0.20)) {
                const el = document.getElementById(k);
                if (el) {
                    const option = [...el.options].find(
                        o => o.value.toLowerCase() === String(val).toLowerCase() || o.text.toLowerCase() === String(val).toLowerCase()
                    );
                    if (option) {
                        el.value = option.value;
                        el.classList.add('detected');
                        el.title = 'Detectado automáticamente; puedes corregirlo.';
                    }
                }
            }
        });

        status.textContent = data.mensaje || (data.modo === 'local'
            ? 'Análisis local listo. El servicio de IA no está conectado; revisa y completa manualmente.'
            : 'Sugerencias listas. Revísalas y corrige cualquier dato antes de publicar.');
    } catch (e) {
        status.textContent = 'No se pudo analizar la foto. Completa las características manualmente. ' + e.message;
    } finally {
        analyzeButton.disabled = false;
    }
});
</script>
<script defer src="https://unpkg.com/maplibre-gl@5.6.0/dist/maplibre-gl.js"></script>
<script defer src="https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.1.3/leaflet-maplibre-gl.js"></script>

</body>
</html>
