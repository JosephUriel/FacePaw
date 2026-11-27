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
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ayudamos a las mascotas de Cusco a volver a casa. Publica una pérdida o hallazgo, busca por foto y conecta con tu comunidad en PetLocate.">
    <title>PetLocate · Juntos, de vuelta a casa</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/index.css?v=20261123-pasos')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/adopciones.css?v=1')) ?>">
</head>
<body class="home-page">
<?php include __DIR__ . '/partials/nav.php'; ?>
<main id="contenido">
    <section class="home-hero home-container" aria-labelledby="hero-title">
        <div class="home-hero-copy">
            <p class="home-eyebrow">CONECTAMOS HUELLAS EN CUSCO</p>
            <h1 id="hero-title">Su lugar favorito<br>es a tu lado.</h1>
            <p class="home-hero-description">Ayudemos a que vuelva a casa. Si perdiste o encontraste una mascota, aquí tienes una comunidad para encontrarla.</p>
            <div class="home-hero-actions">
                <a class="home-button home-button-primary" href="<?= h(url('reportar.php?tipo=perdida')) ?>">Perdí mi mascota <span aria-hidden="true">↗</span></a>
                <a class="home-button home-button-outline" href="<?= h(url('reportar.php?tipo=encontrada')) ?>">Encontré una mascota</a>
            </div>
            <div class="home-hero-links">
                <a class="home-photo-link" href="<?= h(url('buscar.php')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4v13H4z"/><circle cx="12" cy="13" r="4"/></svg> ¿Tienes una foto? Busca coincidencias <span aria-hidden="true">→</span></a>
                <a class="home-photo-link" href="#adopciones">Mascotas en adopción <span aria-hidden="true">↓</span></a>
            </div>
        </div>
        <div class="home-hero-visual">
            <img src="<?= h(url('assets/hero-bg.jpg')) ?>" alt="Un perro golden retriever esperando en casa" width="1376" height="768" fetchpriority="high">
            <span class="home-image-caption">Cada reencuentro empieza con tu ayuda.</span>
        </div>
    </section>

    <section class="home-stats home-container" aria-label="Nuestra comunidad en cifras">
        <p>Una comunidad.<br><strong>Muchas ganas de ayudar.</strong></p>
        <div><strong><?= number_format($stats['perdida']) ?></strong><span>Mascotas perdidas</span></div>
        <div><strong><?= number_format($stats['encontrada']) ?></strong><span>Mascotas encontradas</span></div>
        <div><strong><?= number_format($stats['recuperada']) ?></strong><span>De vuelta en casa</span></div>
    </section>

    <section class="home-reports home-container" aria-labelledby="recent-title">
        <div class="home-section-heading">
            <div><p class="home-eyebrow">CADA PISTA CUENTA</p><h2 id="recent-title">Ayúdalos a volver.</h2><p>Los últimos reportes de nuestra comunidad.</p></div>
            <a class="home-text-link" href="<?= h(url('mapa.php')) ?>">Ver todas en el mapa <span aria-hidden="true">↗</span></a>
        </div>
        <?php if ($reports): ?>
        <div class="home-report-tools" role="group" aria-label="Filtrar los reportes recientes">
            <div class="home-filter-tabs">
                <button type="button" class="is-active" data-species="todos" aria-pressed="true">Todos</button>
                <button type="button" data-species="perro" aria-pressed="false">Perros</button>
                <button type="button" data-species="gato" aria-pressed="false">Gatos</button>
                <button type="button" data-species="otro" aria-pressed="false">Otros</button>
            </div>
            <label class="home-search"><span class="home-sr-only">Buscar en los tres reportes recientes</span><input type="search" id="home-search" placeholder="Buscar por nombre, color o zona…"></label>
        </div>
        <div class="home-report-grid pet-carousel" id="home-pets" data-carousel tabindex="0" role="region" aria-label="Mascotas reportadas recientemente">
            <?php foreach ($reports as $r):
                $recovered = $r['estado'] === 'recuperada';
                $status = $recovered ? 'En casa' : ($r['tipo'] === 'perdida' ? 'Se busca' : 'Encontrada');
                $name = $r['nombre'] ?: 'Mascota sin nombre';
            ?>
            <article class="home-pet-card" data-species="<?= h(strtolower($r['especie'])) ?>" data-search="<?= h($name . ' ' . $r['color'] . ' ' . $r['especie'] . ' ' . $r['direccion_referencia']) ?>">
                <a class="home-pet-image" href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>" aria-label="<?= h('Ver reporte de ' . $name) ?>">
                    <img src="<?= h(url($r['archivo'] ?: 'assets/paw-placeholder.svg')) ?>" alt="<?= h($name) ?>" loading="lazy" width="600" height="420">
                    <span class="home-status <?= $recovered || $r['tipo'] === 'encontrada' ? 'home-status-found' : '' ?>"><?= h($status) ?></span>
                </a>
                <div class="home-pet-content">
                    <span class="home-pet-species"><?= h($r['especie']) ?></span>
                    <h3><?= h($name) ?></h3>
                    <p><?= h($r['direccion_referencia'] ?: 'Cusco') ?></p>
                    <a class="home-text-link" href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>">Ver reporte <span aria-hidden="true">↗</span></a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php $carouselId = 'home-pets'; include __DIR__ . '/partials/carousel-controls.php'; ?>
        <p class="home-empty" id="home-no-results" role="status" hidden>No hay coincidencias entre los últimos tres reportes. Prueba otra búsqueda o explora el mapa.</p>
        <?php else: ?>
        <div class="home-empty"><h3><?= $dbError ? 'Los reportes no están disponibles por el momento.' : 'El próximo reencuentro puede empezar contigo.' ?></h3><p><?= $dbError ? 'Vuelve a intentarlo en unos momentos.' : 'Publica una pérdida o un hallazgo y comparte la información con la comunidad.' ?></p><a class="home-text-link" href="<?= h(url('reportar.php?tipo=perdida')) ?>">Publicar un reporte →</a></div>
        <?php endif; ?>
    </section>

    <section class="adoption-home home-container" id="adopciones" aria-labelledby="adoption-home-title">
        <div class="home-section-heading">
            <div><h2 id="adoption-home-title">Mascotas en adopción</h2><p>Conoce a las mascotas que las veterinarias tienen en adopción.</p></div>
            <a class="home-text-link" href="<?= h(url('adopciones.php')) ?>">Ver todas las adopciones <span aria-hidden="true">↗</span></a>
        </div>
        <?php include __DIR__ . '/partials/adopcion-tarjetas.php'; ?>
    </section>

    <section class="home-how home-container" aria-labelledby="how-title">
        <div class="home-section-heading"><div><p class="home-eyebrow">ESTAMOS PARA AYUDARTE</p><h2 id="how-title">Más cerca, en cuatro pasos.</h2></div></div>
        <ol class="home-steps">
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">01</span>
                <h3>Comparte su historia</h3>
                <p>Publica una foto, sus características y la zona donde se perdió o apareció.</p>
                <a class="home-step-link" href="<?= h(url('reportar.php?tipo=perdida')) ?>">Publicar reporte <span aria-hidden="true">→</span></a>
            </li>
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">02</span>
                <h3>Encuentra una pista</h3>
                <p>Revisa el mapa o busca por foto para encontrar posibles coincidencias.</p>
                <a class="home-step-link" href="<?= h(url('mapa.php')) ?>">Explorar el mapa <span aria-hidden="true">→</span></a>
            </li>
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">03</span>
                <h3>Conecta y reencuentra</h3>
                <p>Contacta desde la ficha del reporte y ayuda a reunir a una familia.</p>
                <p class="home-step-note">Confirma las señas de la mascota antes de coordinar la entrega.</p>
            </li>
            <li class="home-step">
                <span class="home-step-number" aria-hidden="true">04</span>
                <h3>Confirma el reencuentro</h3>
                <p>Si publicaste el reporte, selecciona «Ya está en casa» en Mis reportes.</p>
                <a class="home-step-link" href="<?= h(url('mis-reportes.php')) ?>">Ir a Mis reportes <span aria-hidden="true">→</span></a>
            </li>
        </ol>
    </section>
    <section class="home-search-banner home-container" aria-labelledby="photo-title">
        <div><p class="home-eyebrow">UNA FOTO PUEDE ACERCARLOS</p><h2 id="photo-title">¿Lo has visto por aquí?</h2><p>Compara su foto con las mascotas reportadas en la comunidad.</p></div>
        <a class="home-button home-button-outline" href="<?= h(url('buscar.php')) ?>">Buscar por foto <span aria-hidden="true">↗</span></a>
    </section>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
<script src="<?= h(url('assets/pages/index.js?v=20261118')) ?>" defer></script>
</body>
</html>
