<?php
require_once __DIR__ . '/app/bootstrap.php';

$r = null;
$photos = [];
$adminPreview = false;
$adminSection = 'mascotas';
$backUrl = 'index.php#home-pets';

try {
    $isAdmin = admin_activo();
    $adminPreview = $isAdmin && ($_GET['vista'] ?? '') === 'admin';
    if ($adminPreview) {
        $backUrl = 'admin.php?seccion=mascotas';
        header('Cache-Control: no-store');
    }
    $s = db()->prepare('SELECT r.* FROM reportes r WHERE r.id=?' . ($isAdmin ? '' : " AND r.estado<>'oculto'") . ' LIMIT 1');
    $s->execute([(int) ($_GET['id'] ?? 0)]);
    $r = $s->fetch();

    if ($r) {
        $s = db()->prepare('SELECT archivo FROM fotos WHERE reporte_id=? ORDER BY id');
        $s->execute([$r['id']]);
        $photos = $s->fetchAll();
    }
} catch (Throwable $e) {
}

if ($r) {
    if ($r['estado'] === 'oculto') {
        header('Cache-Control: no-store');
    }
    $id = (int) $r['id'];
    $encontrada = $r['tipo'] === 'encontrada';
    $tipo = $encontrada ? 'Mascota encontrada' : 'Mascota perdida';
    $nombre = trim((string) $r['nombre']) ?: $r['especie'] ?: 'Mascota sin nombre';
    $estado = match ($r['estado']) {
        'recuperada' => 'Reencontrada',
        'cerrado' => 'Cerrado',
        'oculto' => 'Oculto',
        default => 'Activo',
    };
    $caracteristicas = array_filter([
        'Especie' => $r['especie'],
        'Color' => $r['color'],
        'Patrón' => $r['patron'],
        'Pelo' => $r['pelo'],
        'Orejas' => $r['orejas'],
    ], static fn ($valor) => trim((string) $valor) !== '');
    $mostrarContacto = isset($_GET['contactar']);
    $usuario = logged_user();
    $fotoPrincipal = report_image($photos[0] ?? []);
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1<?= $adminPreview ? ', viewport-fit=cover' : '' ?>">
    <title><?= $r ? h($nombre . ' · ' . $tipo) : h(tr('Reporte no encontrado')) ?> · FacePaw</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/detalle.css?v=20261125-ficha')) ?>">
    <?php if ($adminPreview): ?><link rel="stylesheet" href="<?= h(url('assets/pages/admin.css?v=6')) ?>"><?php endif; ?>
    <?php if ($r): ?>
        <?php include __DIR__ . '/partials/mapa-estilos.php'; ?>
    <?php endif; ?>
</head>
<body<?= $adminPreview ? ' class="admin-page"' : '' ?>>

<?php if ($adminPreview): ?>
    <div class="admin-shell">
        <?php include __DIR__ . '/partials/admin-menu.php'; ?>
<?php else: ?>
    <?php include __DIR__ . '/partials/nav.php'; ?>
<?php endif; ?>

<main class="<?= $adminPreview ? 'admin-main' : 'wrap' ?> detail-page">
    <?php if (!$r): ?>
        <div class="empty detail-empty">
            <h1><?= h(tr('Reporte no encontrado')) ?></h1>
            <p>Puede haber sido retirado o el enlace no es correcto.</p>
            <a class="btn" href="<?= h(url($adminPreview ? $backUrl : 'index.php')) ?>"><?= $adminPreview ? 'Volver a Mascotas' : h(tr('Volver al inicio')) ?></a>
        </div>
    <?php else: ?>
        <a class="detail-back" href="<?= h(url($backUrl)) ?>">← Volver a los reportes</a>
        <section class="detail-hero detail-panel" aria-labelledby="detail-title">
            <header class="detail-intro">
                <div class="detail-status">
                    <span class="badge <?= $encontrada ? 'found' : '' ?>"><?= h(tr($tipo)) ?></span>
                    <span class="detail-state"><?= h(tr($estado)) ?></span>
                </div>
                <h1 id="detail-title"><?= h($nombre) ?></h1>
                <p class="detail-reference">Reporte #<?= $id ?> · <?= h($r['direccion_referencia']) ?></p>
                <dl class="detail-dates">
                    <div>
                        <dt>Fecha del evento</dt>
                        <dd><time datetime="<?= h($r['fecha_evento']) ?>"><?= h(date('d/m/Y', strtotime($r['fecha_evento']))) ?></time></dd>
                    </div>
                    <div>
                        <dt>Publicado el</dt>
                        <dd><time datetime="<?= h(date('Y-m-d', strtotime($r['creado_en']))) ?>"><?= h(date('d/m/Y', strtotime($r['creado_en']))) ?></time></dd>
                    </div>
                </dl>

                <?php if ($r['estado'] === 'activo'): ?>
                    <div class="detail-share">
                        <p class="detail-share-title"><?= h(tr('Comparte el reporte')) ?></p>
                        <p><?= h(tr('Envía el afiche por WhatsApp o imprímelo.')) ?></p>
                        <a class="btn detail-primary" href="<?= h(url('afiche.php?id=' . $id)) ?>">
                            <?= h(tr('Ver afiche con QR')) ?> <span aria-hidden="true">→</span>
                        </a>
                    </div>
                <?php endif; ?>
                <a class="detail-contact-link" href="#contacto"><?= h(tr('Ver opciones de contacto')) ?> <span aria-hidden="true">↓</span></a>
            </header>

            <div class="detail-gallery">
                <?php if ($photos): ?>
                    <a class="detail-photo-frame" href="<?= h(url($fotoPrincipal)) ?>" target="_blank" rel="noopener" aria-label="Abrir foto principal de la mascota">
                        <img src="<?= h(url($fotoPrincipal)) ?>" alt="Foto principal de la mascota">
                    </a>
                <?php else: ?>
                    <div class="detail-photo-frame detail-photo-empty">
                        <img src="<?= h(url($fotoPrincipal)) ?>" alt="">
                        <p>Reporte sin fotos</p>
                    </div>
                <?php endif; ?>
                <?php if (count($photos) > 1): ?>
                    <div class="detail-thumbs" aria-label="<?= h(tr('Más fotos de la mascota')) ?>">
                        <?php foreach (array_slice($photos, 1) as $indice => $foto): ?>
                            <a href="<?= h(url($foto['archivo'])) ?>" target="_blank" rel="noopener">
                                <img src="<?= h(url($foto['archivo'])) ?>" alt="Abrir foto <?= $indice + 2 ?> de la mascota" loading="lazy">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <div class="detail-content">
            <section class="detail-panel detail-info" aria-labelledby="detail-info-title">
                <h2 id="detail-info-title"><?= h(tr('Características')) ?></h2>
                <dl class="detail-features">
                    <?php foreach ($caracteristicas as $etiqueta => $valor): ?>
                        <div><dt><?= h(tr($etiqueta)) ?></dt><dd><?= h($valor) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <?php if (trim((string) $r['descripcion']) !== ''): ?>
                    <h3><?= h(tr('Descripción')) ?></h3>
                    <p class="detail-description"><?= nl2br(h($r['descripcion'])) ?></p>
                <?php endif; ?>
                <div class="detail-location">
                    <h2><?= h(tr('Ubicación reportada')) ?></h2>
                    <p><?= h($r['direccion_referencia']) ?></p>
                    <div id="detail-map" class="map petlocate-map" role="region" aria-label="<?= h(tr('Mapa de la ubicación reportada')) ?>" hidden></div>
                    <p id="map-library-status" role="status" hidden><?= h(tr('No se pudo cargar el mapa. Intenta recargar la página.')) ?></p>
                </div>
            </section>

            <aside class="detail-panel detail-contact" id="contacto">
                <h2><?= h(tr('Contacto protegido')) ?></h2>
                <?php if ($mostrarContacto && $usuario): ?>
                    <dl class="detail-contact-data">
                        <div><dt><?= h(tr('Nombre')) ?></dt><dd><?= h($r['contacto_nombre'] ?: 'Persona de contacto') ?></dd></div>
                        <div><dt><?= h(tr('Teléfono')) ?></dt><dd><?= h($r['contacto_telefono']) ?></dd></div>
                        <div><dt><?= h(tr('Correo')) ?></dt><dd><?= h($r['contacto_correo']) ?></dd></div>
                    </dl>
                    <?php
                    $phone = preg_replace('/\D/', '', $r['contacto_telefono'] ?? '');
                    $msg = rawurlencode('Hola, vi tu reporte de ' . ($r['nombre'] ?: 'una mascota') . ' en FacePaw. Quisiera ayudar.');
                    ?>
                    <a class="btn detail-secondary" target="_blank" rel="noopener" href="https://wa.me/<?= h($phone) ?>?text=<?= $msg ?>"><?= h(tr('Abrir WhatsApp')) ?></a>
                <?php elseif ($mostrarContacto): ?>
                    <p><?= h(tr('Inicia sesión para ver la información de contacto.')) ?></p>
                    <a class="btn detail-secondary" href="<?= h(url('ingresar.php')) ?>"><?= h(tr('Ingresar')) ?></a>
                <?php else: ?>
                    <p><?= h(tr('Los datos de contacto están disponibles para quienes hayan iniciado sesión.')) ?></p>
                    <a class="btn detail-secondary" href="<?= h(url('detalle.php?id=' . $id . ($adminPreview ? '&vista=admin' : '') . '&contactar=1#contacto')) ?>"><?= h(tr('Ver datos de contacto')) ?></a>
                <?php endif; ?>

                <hr class="detail-divider">
                <p class="detail-safety"><?= h(tr('El parecido visual no confirma identidad. Coordina en un lugar público y evita enviar dinero o códigos de verificación.')) ?></p>
                <a class="detail-report" href="<?= h(url('denunciar.php?id=' . $id)) ?>"><?= h(tr('Reportar publicación sospechosa')) ?></a>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php if ($adminPreview): ?>
    </div>
<?php else: ?>
    <?php include __DIR__ . '/partials/footer.php'; ?>
<?php endif; ?>

<?php if ($r): ?>
<?php include __DIR__ . '/partials/mapa-scripts.php'; ?>
<script>
if (window.L) {
    const mapa = document.getElementById('detail-map');
    const ubicacion = <?= json_encode([(float) $r['latitud'], (float) $r['longitud']]) ?>;
    mapa.hidden = false;
    const m = L.map(mapa, { scrollWheelZoom: false }).setView(ubicacion, 15);
    configurePetLocateMap(m);
    const nombre = document.createElement('span');
    nombre.textContent = <?= json_encode($nombre, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    L.marker(ubicacion).addTo(m).bindPopup(nombre);
}
</script>
<?php endif; ?>

</body>
</html>
