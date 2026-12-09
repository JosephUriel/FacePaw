<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/alertas-zona.php';
require_login();

header('Cache-Control: no-store');
$usuario = (int) logged_user()['id'];
$zona = null;
$avisos = [];
$error = '';

try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check(403);
        switch ($_POST['accion'] ?? '') {
            case 'activar':
                guardar_zona_alertas($pdo, $usuario, $_POST);
                break;
            case 'desactivar':
                desactivar_zona_alertas($pdo, $usuario);
                break;
            case 'leer':
                $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE usuario_id = ?')
                    ->execute([$usuario]);
                break;
            default:
                throw new InvalidArgumentException('Acción no válida.');
        }
        header('Location: ' . url('alertas.php'), true, 303);
        exit;
    }
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = 'No pudimos guardar el cambio. Inténtalo de nuevo.';
}
try {
    $zona = zona_alertas(db(), $usuario);
    $query = db()->prepare("SELECT n.reporte_id, n.titulo, n.mensaje, n.leida, n.creado_en
                            FROM notificaciones n JOIN reportes r ON r.id = n.reporte_id
                            WHERE n.usuario_id = ? AND r.estado <> 'oculto'
                            ORDER BY n.creado_en DESC, n.id DESC LIMIT 50");
    $query->execute([$usuario]);
    $avisos = $query->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = 'No pudimos cargar tus alertas.';
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alertas por ubicación · FacePaw</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/alertas.css')) ?>">
    <script src="<?= h(url('assets/pages/alertas.js')) ?>" defer></script>
</head>
<body>
<?php include __DIR__ . '/partials/nav.php'; ?>
<main class="wrap zona-page">
    <div class="page-title"><h1><?= h(tr('Alertas por ubicación')) ?></h1></div>
    <?php if ($error): ?><p class="alert error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <section class="form-card">
        <h2><?= $zona ? 'Zona activa · ' . $zona['radio_km'] . ' km' : 'Activa tus alertas' ?></h2>
        <p>Recibe avisos de mascotas perdidas o encontradas cerca de la ubicación que guardes.</p>
        <form method="post" class="zona-form" id="zona-ubicacion">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="accion" value="activar">
            <input type="hidden" name="latitud">
            <input type="hidden" name="longitud">
            <div class="field">
                <label for="radio_km">Radio de alertas</label>
                <select id="radio_km" name="radio_km">
                    <?php foreach (RADIOS_ALERTA_KM as $radio): ?>
                        <option value="<?= $radio ?>" <?= ($zona['radio_km'] ?? 3) === $radio ? 'selected' : '' ?>><?= $radio ?> km</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn"><?= $zona ? 'Actualizar con mi ubicación' : 'Usar mi ubicación' ?></button>
        </form>
        <p class="sub" id="zona-estado" role="status">Guardamos una ubicación aproximada cuando tú la actualizas.</p>
        <?php if ($zona): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <button type="submit" class="btn btn-light" name="accion" value="desactivar">Desactivar alertas</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="form-card">
        <div class="zona-lista-titulo">
            <h2>Notificaciones</h2>
            <?php if (in_array(0, array_column($avisos, 'leida'))): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <button class="btn btn-light" type="submit" name="accion" value="leer">Marcar como leídas</button>
                </form>
            <?php endif; ?>
        </div>
        <?php if (!$avisos): ?><p>Aquí aparecerán las nuevas alertas.</p><?php endif; ?>
        <?php foreach ($avisos as $aviso): ?>
            <a class="zona-aviso" href="<?= h(url('detalle.php?id=' . (int) $aviso['reporte_id'])) ?>">
                <strong><?= h($aviso['titulo']) ?><?= $aviso['leida'] ? '' : ' · Nueva' ?></strong>
                <span><?= h($aviso['mensaje']) ?></span>
                <time><?= h(date('d/m/Y H:i', strtotime($aviso['creado_en']))) ?></time>
            </a>
        <?php endforeach; ?>
    </section>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
