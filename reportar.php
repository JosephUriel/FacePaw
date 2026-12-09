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
            $ruta = local_upload_path($path);
            $especie = (string) $attrs['especie'];
            $visual = $ruta ? ai_visual_data_from_file($ruta, false, in_array(strtolower(trim($especie)), ['perro', 'gato'], true)) : null;
            $embedding = isset($visual['embedding']) ? json_encode($visual['embedding']) : null;
            $pdo->prepare('INSERT INTO fotos(reporte_id, archivo, embedding) VALUES(?, ?, ?)')->execute([$id, $path, $embedding]);
            guardar_identidad_foto($pdo, (int) $pdo->lastInsertId(), $especie, $visual['identidad'] ?? null);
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
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Reportar mascota')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/forms.css?v=20261129-picker')) ?>">
    <script src="<?= h(url('assets/photo-picker.js?v=20261207-idiomas')) ?>" defer></script>
    <link rel="stylesheet" href="<?= h(url('assets/pages/reportar.css?v=20261129-formulario')) ?>">
    <script src="<?= h(url('assets/pages/reportar-foto.js?v=20261207-idiomas')) ?>" defer></script>
    <?php include __DIR__ . '/partials/mapa-estilos.php'; ?>
</head>
<body class="refined-page report-shell">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap report-page" data-report-type="<?= h($tipo) ?>">
    <header class="report-intro">
        <div class="report-hero">
            <div class="report-title-copy">
                <h1><?= $tipo === 'perdida' ? h(tr('Reportar mascota perdida')) : h(tr('Reportar mascota encontrada')) ?></h1>
                <p><?= $tipo === 'perdida' ? h(tr('Comparte una foto y el lugar donde la viste por última vez.')) : h(tr('Comparte una foto y la zona del hallazgo para ayudar a su familia.')) ?></p>
            </div>
        </div>
        <nav class="report-section-nav" aria-label="<?= h(tr('Secciones del formulario')) ?>">
            <a href="#report-details"><span aria-hidden="true">01</span> Foto</a>
            <a href="#report-characteristics"><span aria-hidden="true">02</span> Rasgos</a>
            <a href="#report-data"><span aria-hidden="true">03</span> <?= h(tr('Datos')) ?></a>
            <a href="#report-location"><span aria-hidden="true">04</span> <?= h(tr('Mapa')) ?></a>
        </nav>
    </header>
    <form method="post" enctype="multipart/form-data" class="form-layout" id="report-form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="tipo" value="<?= h($tipo) ?>">

        <section class="form-card">
            <?php if ($error): ?>
                <div class="alert error" role="alert"><?= h($error) ?></div>
            <?php endif; ?>

            <h2 id="report-details" class="step-heading"><span class="step-number">01</span><span><?= h(tr('Foto de la mascota')) ?></span></h2>
            <p class="sub">Elige una foto clara donde se vea el rostro de la mascota.</p>
            <div class="report-photo" data-analysis-url="<?= h(url('analizar.php')) ?>"
                data-loading="<?= h(tr('Analizando la primera foto…')) ?>"
                data-detected="<?= h(tr('Detectado automáticamente. Puedes corregirlo.')) ?>"
                data-ready="<?= h(tr('Revisa las sugerencias antes de publicar.')) ?>"
                data-unavailable="<?= h(tr('La IA no está disponible. Puedes completar las características manualmente.')) ?>"
                data-failed="<?= h(tr('No se pudo analizar la foto. Puedes reintentar o completar las características manualmente.')) ?>"
                data-missing="<?= h(tr('Agrega una foto para activar el análisis.')) ?>">
                <?php
                $photoPicker = [
                    'id' => 'fotos', 'name' => 'fotos[]', 'limit' => 3,
                    'label' => 'Tomar o elegir fotos', 'changeLabel' => 'Cambiar fotos'
                ];
                include __DIR__ . '/partials/photo-picker.php';
                ?>
                <div class="report-analysis">
                    <button type="button" id="analyze" class="analyze-button report-analyze" aria-describedby="analysis-status" disabled><span aria-hidden="true">✦</span> Analizar imagen con IA</button>
                    <p id="analysis-status" class="sub" role="status"><?= h(tr('Agrega una foto para activar el análisis.')) ?></p>
                </div>
            </div>

            <h2 id="report-characteristics" class="step-heading step-gap"><span class="step-number">02</span><span><?= h(tr('Características')) ?></span></h2>
            <p class="sub"><?= h(tr('Los campos verdes se detectaron automáticamente y puedes corregirlos.')) ?></p>

            <div class="form-grid report-characteristics-grid">
                <div class="field">
                    <label for="especie"><?= h(tr('Especie')) ?> *</label>
                    <select name="especie" id="especie" required>
                        <option value=""><?= h(tr('Selecciona')) ?></option>
                        <option value="Perro"><?= h(tr('Perro')) ?></option>
                        <option value="Gato"><?= h(tr('Gato')) ?></option>
                        <option value="Otro"><?= h(tr('Otro')) ?></option>
                    </select>
                </div>

                <div class="field">
                    <label for="color"><?= h(tr('Color')) ?> *</label>
                    <select name="color" id="color" required>
                        <option value=""><?= h(tr('Selecciona')) ?></option>
                        <option value="Negro"><?= h(tr('Negro')) ?></option>
                        <option value="Blanco"><?= h(tr('Blanco')) ?></option>
                        <option value="Marrón"><?= h(tr('Marrón')) ?></option>
                        <option value="Gris"><?= h(tr('Gris')) ?></option>
                        <option value="Canela"><?= h(tr('Canela')) ?></option>
                        <option value="Crema"><?= h(tr('Crema')) ?></option>
                        <option value="Mixto"><?= h(tr('Mixto')) ?></option>
                        <option value="Otro"><?= h(tr('Otro')) ?></option>
                    </select>
                </div>

                <div class="field">
                    <label for="patron"><?= h(tr('Patrón')) ?></label>
                    <select name="patron" id="patron">
                        <option value=""><?= h(tr('No sé')) ?></option>
                        <option value="liso"><?= h(tr('Liso')) ?></option>
                        <option value="manchas"><?= h(tr('Manchas')) ?></option>
                        <option value="rayado"><?= h(tr('Rayado')) ?></option>
                        <option value="bicolor"><?= h(tr('Bicolor')) ?></option>
                    </select>
                </div>

                <div class="field">
                    <label for="pelo"><?= h(tr('Tipo de pelo')) ?></label>
                    <select name="pelo" id="pelo">
                        <option value=""><?= h(tr('No sé')) ?></option>
                        <option value="corto"><?= h(tr('corto')) ?></option>
                        <option value="medio"><?= h(tr('medio')) ?></option>
                        <option value="largo"><?= h(tr('largo')) ?></option>
                        <option value="sin pelo"><?= h(tr('sin pelo')) ?></option>
                    </select>
                </div>

                <div class="field full">
                    <label for="orejas"><?= h(tr('Orejas')) ?></label>
                    <select name="orejas" id="orejas">
                        <option value=""><?= h(tr('No sé')) ?></option>
                        <option value="erguidas"><?= h(tr('erguidas')) ?></option>
                        <option value="caídas"><?= h(tr('caídas')) ?></option>
                        <option value="semicaídas"><?= h(tr('semicaídas')) ?></option>
                        <option value="redondeadas"><?= h(tr('redondeadas')) ?></option>
                    </select>
                </div>
            </div>

            <h2 id="report-data" class="step-heading step-gap"><span class="step-number">03</span><span><?= h(tr('Datos del reporte')) ?></span></h2>

            <div class="form-grid">
                <div class="field full">
                    <label for="nombre"><?= h(tr('Nombre de la mascota')) ?> <?= $tipo === 'encontrada' ? h(tr('(si se conoce)')) : '*' ?></label>
                    <input id="nombre" name="nombre" maxlength="100" <?= $tipo === 'perdida' ? 'required' : '' ?> placeholder="<?= $tipo === 'perdida' ? h(tr('Ej. Luna')) : h(tr('Nombre, si lo conoces')) ?>">
                </div>

                <div class="field full">
                    <label for="descripcion"><?= h(tr('Descripción adicional (opcional)')) ?></label>
                    <textarea id="descripcion" name="descripcion" maxlength="2000" placeholder="Tamaño, collar, señas particulares..."></textarea>
                </div>

                <div class="field">
                    <label for="fecha_evento"><?= h(tr('Fecha de')) ?> <?= $tipo === 'perdida' ? h(tr('pérdida')) : h(tr('hallazgo')) ?> *</label>
                    <input id="fecha_evento" type="date" name="fecha_evento" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="field">
                    <label for="direccion_referencia"><?= h(tr('Zona o referencia *')) ?></label>
                    <input id="direccion_referencia" name="direccion_referencia" required placeholder="Ej. Wanchaq, cerca al mercado">
                </div>

                <div class="field">
                    <label for="contacto_nombre"><?= h(tr('Tu nombre *')) ?></label>
                    <input id="contacto_nombre" name="contacto_nombre" value="<?= h(logged_user()['nombre']) ?>" required>
                </div>

                <div class="field">
                    <label for="telefono"><?= h(tr('Teléfono / WhatsApp *')) ?></label>
                    <input id="telefono" type="tel" autocomplete="tel" name="telefono" inputmode="tel" maxlength="25" value="<?= h($contactPhone) ?>" required placeholder="+51987654321">
                </div>

                <div class="field full">
                    <label for="contacto_correo"><?= h(tr('Correo de contacto *')) ?></label>
                    <input id="contacto_correo" type="email" name="contacto_correo" value="<?= h(logged_user()['correo']) ?>" required>
                </div>
            </div>

            <p class="sub">Tu teléfono y correo se mantienen privados y solo se revelan al pulsar Contactar.</p>


        </section>

        <aside class="form-card" id="report-location">
            <h2 class="step-heading"><span class="step-number map-step-number">04</span><span><?= h(tr('Ubicación')) ?></span></h2>
            <p class="sub"><?= h(tr('Toca o haz clic en el mapa para señalar una zona cercana.')) ?></p>

            <div id="report-map" class="map report-map-canvas petlocate-map" role="region" aria-label="Seleccionar ubicación"></div>

            <p id="map-view-status" class="sub" role="status" hidden></p>
            <div class="card-actions">
                <button type="button" id="geolocate" class="btn-light">◎ Usar mi ubicación</button>
                <span id="coords" class="sub" role="status"><?= h(tr('Selecciona un punto del mapa.')) ?></span>
            </div>

            <input type="hidden" name="latitud" id="latitud" required>
            <input type="hidden" name="longitud" id="longitud" required>

            <div class="notice report-location-notice">
                La ubicación es obligatoria para ayudar a encontrar coincidencias. Marca un lugar público cercano, no necesariamente la dirección exacta de tu vivienda.
            </div>
        </aside>
        <div class="report-submit-bar">
            <p><?= h(tr('¿Todo listo?')) ?><small><?= h(tr('Revisa la foto, los datos y la ubicación antes de publicar.')) ?></small></p>
            <button type="submit" class="publish-button"><span><?= h(tr('Publicar reporte')) ?></span><span aria-hidden="true">→</span></button>
        </div>
    </form>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

<?php include __DIR__ . '/partials/mapa-scripts.php'; ?>
<script>
function initReportLocation() {
    const coords = document.getElementById('coords');
    const geolocate = document.getElementById('geolocate');

    if (!window.L) {
        coords.textContent = 'No se pudo cargar el mapa. Recarga la página para intentarlo de nuevo.';
        geolocate.disabled = true;
        return;
    }

    const map = L.map('report-map').setView(petLocateMapCenter, 13);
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

</script>

</body>
</html>
