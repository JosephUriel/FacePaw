<?php
require_once __DIR__ . '/app/bootstrap.php';

$matches = [];
$message = 'Sube una foto para iniciar una búsqueda visual.';
$fotoUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES['foto']) || !valid_image($_FILES['foto'])) {
        $message = 'Selecciona una imagen válida de máximo 8 MB.';
    } else {
        try {
            $fotoUrl = store_image($_FILES['foto']);
            $queryPath = local_upload_path($fotoUrl);
            $queryEmbedding = $queryPath ? ai_embedding_from_file($queryPath) : null;

            $sql = "SELECT r.*, f.archivo, f.embedding
                    FROM reportes r
                    LEFT JOIN fotos f ON f.id = (
                        SELECT f2.id FROM fotos f2 WHERE f2.reporte_id = r.id ORDER BY f2.id LIMIT 1
                    )
                    WHERE r.estado = 'activo'
                    ORDER BY r.creado_en DESC
                    LIMIT 50";
            $all = db()->query($sql)->fetchAll();

            foreach ($all as $r) {
                $score = null;
                $stored = json_decode((string) ($r['embedding'] ?? ''), true);

                if ($queryEmbedding && is_array($stored) && count($stored) === 512) {
                    $score = cosine_similarity($queryEmbedding, $stored);
                }

                if ($score === null && $queryPath && !empty($r['archivo'])) {
                    $reportPath = local_upload_path($r['archivo']);
                    if ($reportPath) {
                        $score = local_visual_similarity($queryPath, $reportPath);
                    }
                }

                if ($score !== null) {
                    $r['similitud'] = $score;
                    $r['metodo'] = $queryEmbedding && is_array($stored) && count($stored) === 512 ? 'IA visual' : 'comparación local';
                    $matches[] = $r;
                }
            }

            usort($matches, fn($a, $b) => $b['similitud'] <=> $a['similitud']);
            $matches = array_slice($matches, 0, 10);

            $message = $matches
                ? 'Búsqueda completada. La comparación puede ser por IA o una aproximación local basada en color; confirma cada resultado manualmente.'
                : 'No se encontraron fotos comparables. Publica reportes con foto o activa la extensión GD/servicio de IA.';

        } catch (Throwable $e) {
            $message = 'No se pudo consultar la base de datos. Revisa config.php y el script SQL.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buscar por foto · PetLocate</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/forms.css')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/buscar.css')) ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap">
    <div class="page-title search-page-title">
        <div class="search-title-icon" aria-hidden="true">📸</div>
        <div>
            <span class="eyebrow">BÚSQUEDA VISUAL</span>
            <h1>Una foto, una nueva pista.</h1>
            <p class="sub">Una foto puede ayudar a reunir a una mascota con su familia.</p>
        </div>
    </div>

    <div class="visual-search-layout">
    <div class="panel photo-search-panel">
        <div class="search-panel-heading"><span class="search-step-dot">01</span><div><strong>Sube una foto</strong><small>Elige una imagen donde se vea bien la mascota.</small></div></div>
        <form method="post" enctype="multipart/form-data" class="searchbox" id="visual-search-form">
            <label class="photo-search-drop" for="foto">
                <span class="photo-search-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="15" rx="3"/><path d="m8 5 2-3h4l2 3"/><circle cx="12" cy="12.5" r="3.5"/></svg></span>
                <span class="photo-search-copy"><strong id="photo-drop-title">Su foto puede ser el comienzo</strong><small>JPG, PNG o WEBP · máximo 8 MB</small><small id="foto-name">También puedes tomar una foto desde tu teléfono.</small></span>
                <span class="photo-picker-action" id="photo-picker-label">Elegir de mi galería <span aria-hidden="true">↗</span></span>
                <input class="visually-hidden-file" type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <button type="submit" class="photo-search-submit">Buscar coincidencias <span aria-hidden="true">→</span></button>
        </form>

        <img id="search-preview" class="preview search-preview <?= $fotoUrl ? '' : 'hide' ?>" <?= $fotoUrl ? 'src="' . h(url($fotoUrl)) . '"' : '' ?> alt="Vista previa de la foto de búsqueda">

        <p class="notice photo-search-notice">El parecido es una ayuda; la confirmación final la hace una persona.</p>
        <p class="sub" role="status" aria-live="polite"><?= h($message) ?></p>
    </div>

    <aside class="search-tips"><span class="search-tips-label">UNA BUENA FOTO AYUDA</span><h2>Que se vea tal como es.</h2><p>Una imagen clara nos ayuda a comparar sus características.</p><ul><li><span>01</span> Elige una foto con buena luz.</li><li><span>02</span> Procura que se vea su cuerpo y rostro.</li><li><span>03</span> Evita filtros y fotos con varias mascotas.</li></ul><div class="search-tip-note">No necesitas una foto perfecta. Cada pista cuenta.</div></aside>
    </div>
    <?php if ($matches): ?>
        <section class="section">
            <div class="section-head">
                <div>
                    <h2>Top <?= count($matches) ?> reportes parecidos</h2>
                    <p class="sub">El porcentaje es una referencia visual aproximada; confirma cada coincidencia con sus detalles.</p>
                </div>
            </div>

            <div class="search-results pet-carousel" id="search-results" data-carousel tabindex="0" role="region" aria-label="Mascotas con parecido visual">
                <?php foreach ($matches as $r): ?>
                    <article class="match">
                        <img src="<?= h(url($r['archivo'] ?: 'assets/paw-placeholder.svg')) ?>" alt="Foto del reporte">
                        <div>
                            <strong><?= h($r['nombre'] ?: 'Mascota sin nombre') ?></strong>
                            <div class="meta">
                                <?= h($r['especie']) ?> · <?= h($r['color']) ?><br>
                                📍 <?= h($r['direccion_referencia']) ?><br>
                                <?= $r['tipo'] === 'perdida' ? 'Perdida' : 'Encontrada' ?> · <?= h($r['fecha_evento']) ?>
                            </div>
                            <a href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>">Ver detalles</a>
                        </div>
                        <div class="match-action">
                            <div class="similarity"><?= round($r['similitud'] * 100) ?>%</div>
                            <small class="muted"><?= h($r['metodo']) ?></small><br>
                            <a class="btn btn-small" href="<?= h(url('detalle.php?id=' . (int) $r['id'] . '&contactar=1')) ?>">
                                <?= $r['tipo'] === 'perdida' ? 'Es mi mascota' : 'La encontré yo' ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php $carouselId = 'search-results'; include __DIR__ . '/partials/carousel-controls.php'; ?>
        </section>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
