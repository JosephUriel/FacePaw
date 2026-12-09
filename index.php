<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/adopciones.php';

$reports = [];
$stats = ['perdida' => 0, 'encontrada' => 0, 'recuperada' => 0];
$dbError = false;
try {
    $pdo = db();
    $stats['perdida'] = (int) $pdo->query("SELECT COUNT(*) FROM reportes WHERE tipo='perdida' AND estado='activo'")->fetchColumn();
    $stats['encontrada'] = (int) $pdo->query("SELECT COUNT(*) FROM reportes WHERE tipo='encontrada' AND estado='activo'")->fetchColumn();
    $stats['recuperada'] = (int) $pdo->query("SELECT COUNT(*) FROM reportes WHERE estado='recuperada'")->fetchColumn();
    $reports = $pdo->query("SELECT r.*, (SELECT f.archivo FROM fotos f WHERE f.reporte_id=r.id ORDER BY f.id LIMIT 1) archivo FROM reportes r WHERE r.estado IN ('activo','recuperada') ORDER BY r.creado_en DESC LIMIT 3")->fetchAll();
} catch (Throwable $e) {
    $dbError = true;
}

$adopciones = [];
$adopcionesError = false;
try {
    $adopciones = adopciones_publicas(3);
} catch (PDOException $e) {
    $adopcionesError = true;
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h(tr('Ayudamos a las mascotas de Cusco a volver a casa. Publica una pérdida o hallazgo, busca por foto y conecta con tu comunidad en FacePaw.')) ?>">
    <title><?= h(tr('FacePaw · Juntos, de vuelta a casa')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/adopciones.css?v=1')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/index.css?v=20261130-tarjetas-pc')) ?>">
</head>
<body class="home-page">
<?php include __DIR__ . '/partials/nav.php'; ?>
<main id="contenido">
    <section class="home-hero home-container" aria-labelledby="hero-title">
        <div class="home-hero-copy">
            <p class="home-eyebrow"><?= h(tr('CONECTAMOS HUELLAS EN CUSCO')) ?></p>
            <h1 id="hero-title"><?= h(tr('Su lugar favorito')) ?><br><?= h(tr('es a tu lado.')) ?></h1>
            <p class="home-hero-description"><?= h(tr('Ayudemos a que vuelva a casa. Si perdiste o encontraste una mascota, aquí tienes una comunidad para encontrarla.')) ?></p>
            <div class="home-hero-actions">
                <a class="home-button home-button-primary" href="<?= h(url('reportar.php?tipo=perdida')) ?>"><?= h(tr('Perdí mi mascota')) ?> <span aria-hidden="true">↗</span></a>
                <a class="home-button home-button-outline" href="<?= h(url('reportar.php?tipo=encontrada')) ?>"><?= h(tr('Encontré una mascota')) ?></a>
            </div>
            <div class="home-hero-links">
                <a class="home-photo-link" href="<?= h(url('buscar.php')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4v13H4z"/><circle cx="12" cy="13" r="4"/></svg> <?= h(tr('¿Tienes una foto? Busca coincidencias')) ?> <span aria-hidden="true">→</span></a>
                <a class="home-photo-link" href="#adopciones"><?= h(tr('Mascotas en adopción')) ?> <span aria-hidden="true">↓</span></a>
            </div>
        </div>
        <div class="home-hero-visual">
            <img src="<?= h(url('assets/hero-bg.jpg')) ?>" alt="<?= h(tr('Un perro golden retriever esperando en casa')) ?>" width="1376" height="768" fetchpriority="high">
            <span class="home-image-caption"><?= h(tr('Cada reencuentro empieza con tu ayuda.')) ?></span>
        </div>
    </section>

    <section class="home-stats home-container" aria-label="<?= h(tr('Nuestra comunidad en cifras')) ?>">
        <p><?= h(tr('Una comunidad.')) ?><br><strong><?= h(tr('Muchas ganas de ayudar.')) ?></strong></p>
        <div><strong><?= number_format($stats['perdida']) ?></strong><span><?= h(tr('Mascotas perdidas')) ?></span></div>
        <div><strong><?= number_format($stats['encontrada']) ?></strong><span><?= h(tr('Mascotas encontradas')) ?></span></div>
        <div><strong><?= number_format($stats['recuperada']) ?></strong><span><?= h(tr('De vuelta en casa')) ?></span></div>
    </section>

    <section class="home-reports home-container" id="reportes-recientes" aria-labelledby="recent-title">
        <div class="home-section-heading">
            <div><h2 id="recent-title"><?= h(tr('Ayúdalos a volver.')) ?></h2><p><?= h(tr('Explora los reportes recientes y comparte cualquier pista.')) ?></p></div>
            <a class="home-section-action" href="<?= h(url('mapa.php')) ?>"><?= h(tr('Ver reportes en el mapa')) ?> <span aria-hidden="true">↗</span></a>
        </div>
        <?php if ($reports): ?>
        <div class="home-report-tools" role="group" aria-label="<?= h(tr('Filtrar los reportes recientes')) ?>">
            <div class="home-filter-tabs">
                <button type="button" class="is-active" data-species="todos" aria-pressed="true"><?= h(tr('Todos')) ?></button>
                <button type="button" data-species="perro" aria-pressed="false"><?= h(tr('Perros')) ?></button>
                <button type="button" data-species="gato" aria-pressed="false"><?= h(tr('Gatos')) ?></button>
                <button type="button" data-species="otro" aria-pressed="false"><?= h(tr('Otros')) ?></button>
            </div>
            <label class="home-search"><span class="home-sr-only"><?= h(tr('Buscar en los tres reportes recientes')) ?></span><input type="search" id="home-search" placeholder="<?= h(tr('Buscar por nombre, color o zona…')) ?>"></label>
        </div>
        <div class="home-report-grid home-carousel" id="home-pets" data-carousel tabindex="0" role="region" aria-label="<?= h(tr('Reportes recientes')) ?>">
            <?php foreach ($reports as $r):
                $statusKey = $r['estado'] === 'recuperada' ? 'home' : ($r['tipo'] === 'perdida' ? 'lost' : 'found');
                $status = ['home' => 'De vuelta en casa', 'lost' => 'Se busca', 'found' => 'Encontrada'][$statusKey];
                $name = $r['nombre'] ?: tr('Mascota sin nombre');
                $detailUrl = url('detalle.php?id=' . (int) $r['id']);
                $photo = $r['archivo'] ?: 'assets/paw-placeholder.svg';
            ?>
            <article class="home-report-card" data-species="<?= h(strtolower($r['especie'])) ?>" data-search="<?= h($name . ' ' . $r['color'] . ' ' . $r['especie'] . ' ' . $r['direccion_referencia']) ?>">
                <div class="home-report-photo<?= $r['archivo'] ? '' : ' home-report-placeholder' ?>">
                    <img src="<?= h(url($photo)) ?>" alt="<?= $r['archivo'] ? h(tr('Foto de') . ' ' . $name) : '' ?>" loading="lazy" decoding="async" width="600" height="420">
                    <span class="home-report-status home-report-status-<?= $statusKey ?>"><?= h(tr($status)) ?></span>
                </div>
                <div class="home-report-content">
                    <h3><?= h($name) ?></h3>
                    <p class="home-report-meta"><?= h(tr($r['especie'])) ?><?= $r['color'] ? ' · ' . h(tr($r['color'])) : '' ?></p>
                    <p class="home-report-location">
                        <span><?= h($r['direccion_referencia'] ?: 'Cusco') ?></span>
                        <?php if (!empty($r['fecha_evento'])): ?>
                            <time datetime="<?= h($r['fecha_evento']) ?>"><?= h(date('d/m/Y', strtotime($r['fecha_evento']))) ?></time>
                        <?php endif; ?>
                    </p>
                    <a class="home-card-action" href="<?= h($detailUrl) ?>" aria-label="<?= h(tr('Ver reporte de') . ' ' . $name) ?>"><?= h(tr('Ver reporte')) ?> <span aria-hidden="true">→</span></a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php $carouselId = 'home-pets'; include __DIR__ . '/partials/carousel-controls.php'; ?>
        <p class="home-empty" id="home-no-results" role="status" hidden><?= h(tr('No hay coincidencias entre los últimos tres reportes. Prueba otra búsqueda o explora el mapa.')) ?></p>
        <?php else: ?>
        <div class="home-empty"><h3><?= $dbError ? h(tr('Los reportes no están disponibles por el momento.')) : h(tr('El próximo reencuentro puede empezar contigo.')) ?></h3><p><?= $dbError ? h(tr('Vuelve a intentarlo en unos momentos.')) : h(tr('Publica una pérdida o un hallazgo y comparte la información con la comunidad.')) ?></p><a class="home-text-link" href="<?= h(url('reportar.php?tipo=perdida')) ?>"><?= h(tr('Publicar un reporte')) ?> →</a></div>
        <?php endif; ?>
    </section>

    <section class="adoption-home home-container" id="adopciones" aria-labelledby="adoption-home-title">
        <div class="home-section-heading">
            <div><h2 id="adoption-home-title"><?= h(tr('Mascotas en adopción')) ?></h2><p><?= h(tr('Conoce a quienes buscan hogar y consulta directamente con su veterinaria.')) ?></p></div>
            <a class="home-section-action" href="<?= h(url('adopciones.php')) ?>"><?= h(tr('Ver todas las adopciones')) ?> <span aria-hidden="true">↗</span></a>
        </div>
        <?php
        $adoptionCarouselId = 'home-adoptions';
        include __DIR__ . '/partials/adopcion-tarjetas.php';
        ?>
    </section>

    <section class="home-how home-container" aria-labelledby="how-title">
        <div class="home-section-heading"><div><p class="home-eyebrow"><?= h(tr('ESTAMOS PARA AYUDARTE')) ?></p><h2 id="how-title"><?= h(tr('Más cerca, en cuatro pasos.')) ?></h2></div></div>
        <ol class="home-steps">
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">01</span>
                <h3><?= h(tr('Comparte su historia')) ?></h3>
                <p><?= h(tr('Publica una foto, sus características y la zona donde se perdió o apareció.')) ?></p>
                <a class="home-step-link" href="<?= h(url('reportar.php?tipo=perdida')) ?>"><?= h(tr('Publicar reporte')) ?> <span aria-hidden="true">→</span></a>
            </li>
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">02</span>
                <h3><?= h(tr('Encuentra una pista')) ?></h3>
                <p><?= h(tr('Revisa el mapa o busca por foto para encontrar posibles coincidencias.')) ?></p>
                <a class="home-step-link" href="<?= h(url('mapa.php')) ?>"><?= h(tr('Explorar el mapa')) ?> <span aria-hidden="true">→</span></a>
            </li>
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">03</span>
                <h3><?= h(tr('Conecta y reencuentra')) ?></h3>
                <p><?= h(tr('Contacta desde la ficha del reporte y ayuda a reunir a una familia.')) ?></p>
                <p class="home-step-note"><?= h(tr('Confirma las señas de la mascota antes de coordinar la entrega.')) ?></p>
            </li>
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">04</span>
                <h3><?= h(tr('Confirma el reencuentro')) ?></h3>
                <p><?= h(tr('Si publicaste el reporte, selecciona «Ya está en casa» en Mis reportes.')) ?></p>
                <a class="home-step-link" href="<?= h(url('mis-reportes.php')) ?>"><?= h(tr('Ir a Mis reportes')) ?> <span aria-hidden="true">→</span></a>
            </li>
        </ol>
    </section>
    <section class="home-search-banner home-container" aria-labelledby="photo-title">
        <div><p class="home-eyebrow"><?= h(tr('UNA FOTO PUEDE ACERCARLOS')) ?></p><h2 id="photo-title"><?= h(tr('¿Lo has visto por aquí?')) ?></h2><p><?= h(tr('Compara su foto con las mascotas reportadas en la comunidad.')) ?></p></div>
        <a class="home-button home-button-outline" href="<?= h(url('buscar.php')) ?>"><?= h(tr('Buscar por foto')) ?> <span aria-hidden="true">↗</span></a>
    </section>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
<script src="<?= h(url('assets/pages/index.js?v=20261130-tarjetas')) ?>" defer></script>
</body>
</html>
