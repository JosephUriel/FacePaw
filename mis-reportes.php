<?php
require_once __DIR__ . '/app/bootstrap.php';
require_login();

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'recuperada') {
            $s = db()->prepare("UPDATE reportes SET estado='recuperada' WHERE id=? AND usuario_id=?");
        } elseif ($action === 'cerrar') {
            $s = db()->prepare("UPDATE reportes SET estado='cerrado' WHERE id=? AND usuario_id=?");
        } elseif ($action === 'eliminar') {
            $s = db()->prepare("UPDATE reportes SET estado='oculto' WHERE id=? AND usuario_id=?");
        } else {
            throw new RuntimeException('Acción no válida');
        }

        $s->execute([$id, logged_user()['id']]);
        $msg = 'Se actualizó el reporte.';
    } catch (Throwable $e) {
        $msg = 'No se pudo actualizar el reporte.';
    }
}

$rows = [];

try {
    $s = db()->prepare("SELECT r.*,
                               (SELECT f.archivo FROM fotos f WHERE f.reporte_id = r.id ORDER BY f.id LIMIT 1) archivo
                        FROM reportes r
                        WHERE usuario_id = ?
                        ORDER BY creado_en DESC");
    $s->execute([logged_user()['id']]);
    $rows = $s->fetchAll();
} catch (Throwable $e) {
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Mis reportes')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/mis-reportes.css?v=20261123-acciones')) ?>">
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap my-reports-page">
    <div class="page-title my-reports-heading">
        <div><span class="eyebrow"><?= h(tr('TU ESPACIO EN FACEPAW')) ?></span><h1><?= h(tr('Mis reportes')) ?></h1><p class="sub"><?= h(tr('Cada publicación es una oportunidad de volver a casa.')) ?></p></div>
        <a class="ui-button ui-button-primary" href="<?= h(url('reportar.php?tipo=perdida')) ?>"><span aria-hidden="true">＋</span> Nuevo reporte</a>
    </div>
    <?php if ($msg): ?><div class="alert" role="status"><?= h($msg) ?></div><?php endif; ?>
    <?php
        $counts = ['activo' => 0, 'recuperada' => 0, 'cerrado' => 0];
        foreach ($rows as $row) { if (isset($counts[$row['estado']])) $counts[$row['estado']]++; }
    ?>
    <div class="my-reports-summary" aria-label="Resumen de tus reportes">
        <div><span class="summary-dot active-dot"></span><span>En búsqueda<strong><?= $counts['activo'] ?></strong></span></div>
        <div><span class="summary-dot recovered-dot"></span><span>En casa<strong><?= $counts['recuperada'] ?></strong></span></div>
        <div><span class="summary-dot closed-dot"></span><span>Cerrados<strong><?= $counts['cerrado'] ?></strong></span></div>
    </div>
    <?php if (!$rows): ?>
        <div class="empty my-reports-empty"><span aria-hidden="true">♡</span><h2>Tu primera historia empieza aquí</h2><p>Publica una mascota perdida o encontrada y podrás seguir su reporte desde este espacio.</p><a class="ui-button ui-button-primary" href="<?= h(url('reportar.php?tipo=perdida')) ?>">Crear mi primer reporte →</a></div>
    <?php else: ?>
        <div class="my-report-filters" role="group" aria-label="Filtrar mis reportes">
            <?php foreach (['todos' => 'Todos', 'activo' => 'Activos', 'recuperada' => 'En casa', 'cerrado' => 'Cerrados', 'oculto' => 'Ocultos'] as $key => $label): ?>
            <button type="button" data-report-filter="<?= h($key) ?>" aria-pressed="<?= $key === 'todos' ? 'true' : 'false' ?>"><?= h($label) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="cards my-report-cards pet-carousel" id="my-report-cards" data-carousel tabindex="0" role="region" aria-label="Tus mascotas reportadas">
        <?php foreach ($rows as $r):
            $name = $r['nombre'] ?: 'Mascota sin nombre';
            $labels = ['activo' => 'Activo', 'recuperada' => 'De vuelta en casa', 'cerrado' => 'Cerrado', 'oculto' => 'Oculto'];
        ?>
            <article class="card my-report-card" data-report-state="<?= h($r['estado']) ?>">
                <a class="my-report-photo" href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>"><img class="card-photo" src="<?= h(url($r['archivo'] ?: 'assets/paw-placeholder.svg')) ?>" alt="<?= h($name) ?>" loading="lazy"><span class="report-state state-<?= h($r['estado']) ?>"><?= h($labels[$r['estado']] ?? $r['estado']) ?></span></a>
                <div class="card-body">
                    <div class="my-report-meta"><span><?= $r['tipo'] === 'perdida' ? 'PÉRDIDA' : 'HALLAZGO' ?> · <?= h($r['especie']) ?></span><span>#<?= (int) $r['id'] ?></span></div>
                    <h2><?= h($name) ?></h2>
                    <p class="my-report-location"><?= h($r['direccion_referencia'] ?: 'Cusco') ?></p>
                    <p class="my-report-date">Fecha del reporte: <?= h($r['fecha_evento']) ?></p>
                    <div class="my-report-action-row">
                        <a class="ui-button ui-button-outline" href="<?= h(url('detalle.php?id=' . (int) $r['id'])) ?>">Ver publicación <span aria-hidden="true">↗</span></a>
                        <?php if ($r['estado'] === 'activo'): ?>
                            <a class="ui-button ui-button-outline" href="<?= h(url('mapa.php?reporte=' . (int) $r['id'])) ?>">Ver en el mapa</a>
                        <?php endif; ?>
                    </div>
                    <form method="post" class="my-reports-actions">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <?php if ($r['estado'] === 'activo'): ?><button class="ui-button ui-button-success" name="action" value="recuperada"><span aria-hidden="true">♡</span> <?= h(tr('Ya está en casa')) ?></button><?php endif; ?>
                        <details class="report-more"><summary>Administrar reporte <span aria-hidden="true">＋</span></summary><div class="my-report-action-row">
                            <?php if ($r['estado'] === 'activo'): ?><button class="ui-button ui-button-outline" name="action" value="cerrar" data-confirm="¿Cerrar este reporte? Dejará de aparecer como activo."><?= h(tr('Cerrar reporte')) ?></button><?php endif; ?>
                            <?php if ($r['estado'] !== 'oculto'): ?><button class="report-hide-button" name="action" value="eliminar" data-confirm="¿Ocultar este reporte de las publicaciones públicas?">Ocultar publicación</button><?php else: ?><p>Esta publicación está oculta.</p><?php endif; ?>
                        </div></details>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <?php $carouselId = 'my-report-cards'; include __DIR__ . '/partials/carousel-controls.php'; ?>
        <p class="report-filter-empty" role="status" hidden>No tienes reportes en este estado.</p>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
