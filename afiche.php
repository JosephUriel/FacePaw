<?php
require_once __DIR__ . '/app/bootstrap.php';

$report = false;
try {
    $query = db()->prepare("SELECT r.id, r.tipo, r.nombre, r.especie, r.fecha_evento,
                                   r.direccion_referencia,
                                   (SELECT archivo FROM fotos WHERE reporte_id = r.id ORDER BY id LIMIT 1) AS archivo
                            FROM reportes r WHERE r.id = ? AND r.estado = 'activo'");
    $query->execute([(int) ($_GET['id'] ?? 0)]);
    $report = $query->fetch();
    if (!$report) {
        http_response_code(404);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(503);
}

if ($report) {
    $detalle = 'detalle.php?id=' . (int) $report['id'];
    $publicBase = rtrim((string) ($config['public_base_url'] ?? ''), '/');
    $enlaceQr = preg_match('~^https?://~i', $publicBase) ? $publicBase . '/' . ruta_publica($detalle) : url($detalle);
    $nombre = trim((string) $report['nombre']) ?: ucfirst($report['especie']);
    $estado = $report['tipo'] === 'perdida' ? 'Mascota perdida' : 'Mascota encontrada';
    $fecha = date('d/m/Y', strtotime($report['fecha_evento']));
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Afiche del reporte · FacePaw')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/afiche.css?v=20261125-ficha')) ?>">
    <?php if ($report): ?>
        <script src="<?= h(url('assets/vendor/qrcode-generator-2.0.4.js')) ?>" defer></script>
        <script src="<?= h(url('assets/pages/afiche.js?v=20261205-pin-ampliado')) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="afiche-body">
<main class="wrap afiche-page">
    <?php if (!$report): ?>
        <h1>Afiche no disponible</h1>
        <p>Los afiches se generan para reportes activos.</p>
        <a class="btn" href="<?= h(url('index.php')) ?>"><?= h(tr('Volver al inicio')) ?></a>
    <?php else: ?>
        <div class="afiche-ui">
            <a class="afiche-volver" href="<?= h(url($detalle)) ?>">← Volver al reporte</a>
            <h1>Afiche de <?= h($nombre) ?></h1>
            <div class="afiche-actions" role="group" aria-label="Acciones del afiche">
                <button class="btn" type="button" id="afiche-descargar" disabled>Descargar PNG</button>
                <button class="btn btn-light" type="button" id="afiche-imprimir" disabled>Imprimir</button>
                <button class="btn btn-light" type="button" id="afiche-compartir" hidden>Compartir</button>
                <a class="btn btn-light" id="afiche-whatsapp" target="_blank" rel="noopener" hidden>WhatsApp</a>
            </div>
        </div>
        <canvas id="afiche" width="1240" height="1754" role="img" hidden
                aria-label="<?= h("$estado. $nombre. $fecha. " . $report['direccion_referencia'] . '. FacePaw y Tupoint.') ?>"
                data-id="<?= (int) $report['id'] ?>"
                data-tipo="<?= h($report['tipo']) ?>"
                data-estado="<?= h($estado) ?>"
                data-nombre="<?= h($nombre) ?>"
                data-fecha="<?= h($fecha) ?>"
                data-zona="<?= h($report['direccion_referencia']) ?>"
                data-foto="<?= h(url(report_image($report))) ?>"
                data-fallback="<?= h(url('assets/paw-placeholder.svg')) ?>"
                data-logo-pin="<?= h(url('assets/facepaw-pin.svg?v=solido')) ?>"
                data-logo-tupoint="<?= h(url('assets/tupoint-logo.png')) ?>"
                data-enlace="<?= h($enlaceQr) ?>"></canvas>
        <p id="afiche-estado" class="afiche-estado" role="status">Preparando el afiche…</p>
        <noscript>Activa JavaScript para generar el afiche y su código QR.</noscript>
    <?php endif; ?>
</main>
</body>
</html>
