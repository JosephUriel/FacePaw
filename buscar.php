<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/busqueda-visual.php';

$matches = [];
$message = '';
$hasSearched = $_SERVER['REQUEST_METHOD'] === 'POST';
$fotoUrl = '';
$detectedSpecies = '';

if ($hasSearched) {
    if (empty($_FILES['foto']) || !valid_image($_FILES['foto'])) {
        $message = 'Selecciona una imagen válida de máximo 8 MB.';
    } else {
        try {
            $fotoUrl = store_image($_FILES['foto']);
            $queryPath = local_upload_path($fotoUrl);
            if (!$queryPath) throw new RuntimeException('No se encontró la foto de búsqueda.');
            $visual = ai_visual_data_from_file($queryPath, true, true);
            $result = buscar_con_datos_visuales(db(), $queryPath, $visual, '');
            $detectedSpecies = $result['especie_detectada'];
            $matches = $result['coincidencias'];

            if ($matches) {
                $message = 'Confirma el parecido comparando las fotos y revisando el reporte.';
            } elseif ($visual === null) {
                $message = 'No encontramos esa misma foto en los reportes activos. La comparación por IA no está disponible en este momento.';
            } else {
                $message = 'No encontramos reportes con suficiente parecido. Prueba con otra foto clara de la mascota.';
            }

        } catch (Throwable $e) {
            error_log($e->getMessage());
            $message = 'No se pudo completar la búsqueda. Inténtalo de nuevo.';
        }
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Buscar por foto · FacePaw')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/forms.css?v=20261129-picker')) ?>">
    <script src="<?= h(url('assets/photo-picker.js?v=20261207-idiomas')) ?>" defer></script>
    <link rel="stylesheet" href="<?= h(url('assets/pages/buscar.css?v=20261129-picker')) ?>">
    <script src="<?= h(url('assets/pages/buscar.js?v=20261207-idiomas')) ?>" defer></script>
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap visual-search">
    <?php if ($matches): ?>
        <section class="visual-results" aria-labelledby="resultado-busqueda">
            <header class="visual-result-header">
                <img class="visual-query-photo" src="<?= h(url($fotoUrl)) ?>" alt="<?= h(tr('Foto consultada')) ?>" width="76" height="76">
                <div>
                    <h1 id="resultado-busqueda" tabindex="-1"><?= h(count($matches) === 1 ? tr('1 posible coincidencia') : sprintf(tr('%d posibles coincidencias'), count($matches))) ?></h1>
                    <p><?= h(tr($message)) ?></p>
                    <?php if ($detectedSpecies !== ''): ?><p class="visual-detected"><?= h(tr('Especie detectada:')) ?> <?= h(tr($detectedSpecies)) ?></p><?php endif; ?>
                </div>
                <a class="visual-button visual-button-secondary" href="<?= h(url('buscar.php')) ?>"><?= h(tr('Buscar otra foto')) ?> <span aria-hidden="true">↗</span></a>
            </header>

            <div class="visual-result-grid">
                <?php foreach ($matches as $r): ?>
                    <?php
                    $detailUrl = 'detalle.php?id=' . (int) $r['id'];
                    $isLost = $r['tipo'] === 'perdida';
                    $name = $r['nombre'] ?: tr('Mascota sin nombre');
                    $similarity = $r['exacta'] ? 100 : max(0, min(99, (int) round($r['similitud'] * 100)));
                    ?>
                    <article class="visual-match">
                        <div class="visual-match-media">
                            <img src="<?= h(url($r['archivo'] ?: 'assets/paw-placeholder.svg')) ?>" alt="" decoding="async">
                            <span class="visual-badge<?= $r['exacta'] ? ' visual-badge-exact' : '' ?>">
                                <strong><?= $similarity ?>%</strong> <?= h(tr($r['exacta'] ? 'Misma foto' : 'de parecido visual')) ?>
                            </span>
                        </div>
                        <div class="visual-match-info">
                            <p class="visual-match-status<?= $isLost ? ' visual-match-lost' : '' ?>"><?= h(tr($isLost ? 'Perdida' : 'Encontrada')) ?> <span>· <?= h($r['fecha_evento']) ?></span></p>
                            <h2><?= h($name) ?></h2>
                            <p><?= h(tr($r['especie'])) ?><?= !empty($r['color']) ? ' · ' . h(tr($r['color'])) : '' ?></p>
                            <?php if (!empty($r['direccion_referencia'])): ?><p><?= h($r['direccion_referencia']) ?></p><?php endif; ?>
                            <div class="visual-match-actions">
                                <a class="visual-button visual-button-primary" href="<?= h(url($detailUrl)) ?>" aria-label="<?= h(tr('Ver reporte de')) ?> <?= h($name) ?>"><?= h(tr('Ver reporte')) ?> <span aria-hidden="true">→</span></a>
                                <a class="visual-button visual-button-secondary" href="<?= h(url($detailUrl . '&contactar=1#contacto')) ?>" aria-label="<?= h(tr('Ver datos de contacto para')) ?> <?= h($name) ?>"><?= h(tr('Contacto')) ?></a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <header class="visual-intro">
            <h1><?= h(tr('Buscar por foto')) ?></h1>
            <p><?= h(tr('Elige una foto de la mascota para buscar coincidencias entre los reportes activos.')) ?></p>
        </header>
        <div class="visual-form-card">
            <?php if ($hasSearched): ?>
                <div class="visual-feedback" id="resultado-busqueda" tabindex="-1">
                    <?php if ($fotoUrl): ?><img class="visual-query-photo" src="<?= h(url($fotoUrl)) ?>" alt="<?= h(tr('Foto consultada')) ?>" width="76" height="76"><?php endif; ?>
                    <div>
                        <h2><?= h(tr('Resultado de la búsqueda')) ?></h2>
                        <p><?= h(tr($message)) ?></p>
                        <?php if ($detectedSpecies !== ''): ?><p class="visual-detected"><?= h(tr('Especie detectada:')) ?> <?= h(tr($detectedSpecies)) ?></p><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= h(url('buscar.php#resultado-busqueda')) ?>" enctype="multipart/form-data" id="photo-search-form" class="visual-form"
                data-loading-label="<?= h(tr('Buscando coincidencias…')) ?>" data-loading-message="<?= h(tr('Estamos comparando la foto con los reportes activos.')) ?>">
                <?php
                $photoPicker = ['id' => 'search-photo', 'name' => 'foto', 'gif' => false];
                include __DIR__ . '/partials/photo-picker.php';
                ?>
                <button type="submit" class="visual-button visual-button-primary"><span id="photo-search-submit-label"><?= h(tr('Buscar coincidencias')) ?></span> <span aria-hidden="true">→</span></button>
            </form>
            <p class="visual-form-status" id="photo-search-status" role="status"></p>
            <details class="visual-tips">
                <summary><?= h(tr('Consejos para elegir la foto')) ?></summary>
                <p><?= h(tr('Busca una foto con buena luz donde se vean el rostro y el cuerpo de la mascota. Evita filtros y procura que salga sola.')) ?></p>
            </details>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
