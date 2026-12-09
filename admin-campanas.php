<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/campanas.php';
require_login();

if (!admin_activo()) {
    http_response_code(403);
    exit('Acceso restringido al administrador.');
}
header('Cache-Control: no-store');

$pdo = db();
$adminSection = 'campanas';
$adminUrl = url('admin-campanas.php');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$msg = $_SESSION['campanas_aviso'] ?? '';
unset($_SESSION['campanas_aviso']);
$error = '';
$migracionPendiente = false;
$camposSede = ['distrito', 'sector', 'lugar', 'inicio', 'fin', 'latitud', 'longitud'];
$sedeVacia = array_fill_keys($camposSede, '');
$campana = ['titulo' => '', 'organizador' => '', 'servicios' => '', 'afiche' => null, 'publicada' => 0];
$sedes = [$sedeVacia];
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check(403);

try {
    $campanas = $pdo->query('SELECT c.id, c.titulo, c.organizador, c.publicada, COUNT(s.id) AS sedes
                            FROM campanas_veterinarias c LEFT JOIN campanas_sedes s ON s.campana_id = c.id
                            GROUP BY c.id, c.titulo, c.organizador, c.publicada ORDER BY c.id DESC')->fetchAll();
    if ($id) {
        $query = $pdo->prepare('SELECT * FROM campanas_veterinarias WHERE id = ?');
        $query->execute([$id]);
        $registro = $query->fetch();
        if (!$registro) {
            http_response_code(404);
            exit('Campaña no encontrada.');
        }
        $campana = $registro;
        $query = $pdo->prepare('SELECT * FROM campanas_sedes WHERE campana_id = ? ORDER BY id');
        $query->execute([$id]);
        $sedes = $query->fetchAll() ?: [$sedeVacia];
        foreach ($sedes as &$sede) {
            foreach (['inicio', 'fin'] as $campo) {
                $sede[$campo] = str_replace(' ', 'T', substr($sede[$campo], 0, 16));
            }
        }
        unset($sede);
    }
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') throw $e;
    $migracionPendiente = true;
    http_response_code(503);
}

if (!$migracionPendiente && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $campana = array_replace($campana, datos_form_campana($_POST, ['titulo', 'organizador', 'servicios']));
    $campana['publicada'] = ($_POST['publicada'] ?? '') === '1' ? 1 : 0;
    $enviadas = is_array($_POST['sedes'] ?? null) ? $_POST['sedes'] : [];
    $sedes = array_values(array_map(static fn ($sede) => datos_form_campana(is_array($sede) ? $sede : [], $camposSede), $enviadas));
    $nuevoAfiche = null;
    try {
        if (($_POST['sedes_completas'] ?? '') !== '1') {
            throw new InvalidArgumentException('El formulario está incompleto. Revisa el tamaño del afiche y vuelve a enviarlo.');
        }
        $validadas = validar_campana($campana, $sedes);
        if (isset($_FILES['afiche']) && $_FILES['afiche']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $nuevoAfiche = store_image($_FILES['afiche']);
            } catch (RuntimeException $e) {
                throw new InvalidArgumentException($e->getMessage());
            }
        }
        [$id, $aficheAnterior] = guardar_campana($pdo, $id, $campana, $validadas, $nuevoAfiche, isset($_POST['quitar_afiche']));
        if ($aficheAnterior && ($ruta = local_upload_path($aficheAnterior))) @unlink($ruta);
        $_SESSION['campanas_aviso'] = 'Campaña guardada.';
        header('Location: ' . $adminUrl . '?id=' . $id, true, 303);
        exit;
    } catch (Throwable $e) {
        if ($nuevoAfiche && ($ruta = local_upload_path($nuevoAfiche))) @unlink($ruta);
        if ($e instanceof InvalidArgumentException) {
            $error = $e->getMessage();
            http_response_code(422);
        } else {
            error_log($e->getMessage());
            $error = 'No se pudo guardar la campaña. Intenta nuevamente.';
            http_response_code(500);
        }
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Campañas veterinarias · Administración · FacePaw</title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/admin.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/admin-campanas.css')) ?>">
    <?php if (!$migracionPendiente) include __DIR__ . '/partials/mapa-estilos.php'; ?>
    <link rel="stylesheet" href="<?= h(url('assets/pages/forms.css?v=20261129-picker')) ?>">
    <script src="<?= h(url('assets/photo-picker.js?v=20261207-idiomas')) ?>" defer></script>
</head>
<body class="admin-page">
<div class="admin-shell">
    <?php include __DIR__ . '/partials/admin-menu.php'; ?>
    <main class="admin-main">
        <header class="admin-section-head">
            <h1>Campañas veterinarias</h1>
            <a href="<?= h(url('mapa.php?mostrar=campanas')) ?>">Ver campañas en el mapa <span aria-hidden="true">↗</span></a>
        </header>
        <?php if ($migracionPendiente): ?>
            <p class="admin-notice" role="alert">Para habilitar las campañas, importa <code>database/migrate-campanas.sql</code> en la base de datos de FacePaw.</p>
        <?php else: ?>
            <?php if ($msg): ?><p class="admin-notice" role="status"><?= h($msg) ?></p><?php endif; ?>
            <?php if ($error): ?><p class="admin-notice" role="alert"><?= h($error) ?></p><?php endif; ?>

            <form class="admin-surface campaign-form" method="post" enctype="multipart/form-data" action="<?= h($adminUrl . ($id ? '?id=' . $id : '')) ?>">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <div class="campaign-form-heading">
                    <h2><?= $id ? 'Editar campaña' : 'Nueva campaña' ?></h2>
                    <?php if ($id): ?><a href="<?= h($adminUrl) ?>">Crear otra campaña</a><?php endif; ?>
                </div>
                <div class="campaign-form-grid">
                    <label>Nombre de la campaña<input name="titulo" maxlength="160" value="<?= h($campana['titulo']) ?>" required></label>
                    <label>Entidad organizadora<input name="organizador" maxlength="160" value="<?= h($campana['organizador']) ?>" required></label>
                    <label class="campaign-wide">Servicios y animales que pueden asistir<textarea name="servicios" maxlength="600" rows="3" required><?= h($campana['servicios']) ?></textarea></label>
                    <?php
                    $photoPicker = [
                        'id' => 'campaign-poster', 'name' => 'afiche', 'required' => false,
                        'label' => 'Elegir afiche (opcional)', 'changeLabel' => 'Cambiar afiche'
                    ];
                    include __DIR__ . '/partials/photo-picker.php';
                    ?>
                    <label>Visibilidad
                        <select name="publicada">
                            <option value="0">Oculta</option>
                            <option value="1"<?= $campana['publicada'] ? ' selected' : '' ?>>Publicada en el mapa</option>
                        </select>
                    </label>
                    <?php if ($campana['afiche']): ?>
                        <div class="campaign-poster-actions">
                            <a href="<?= h(url($campana['afiche'])) ?>" target="_blank" rel="noopener">Ver afiche actual</a>
                            <label><input type="checkbox" name="quitar_afiche" value="1"<?= isset($_POST['quitar_afiche']) ? ' checked' : '' ?>> Quitar afiche</label>
                        </div>
                    <?php endif; ?>
                </div>

                <h2>Sedes y horarios</h2>
                <p>Agrega una sede por lugar y horario. Las fechas se registran en hora de Perú.</p>
                <div id="campaign-venues">
                    <?php foreach ($sedes ?: [$sedeVacia] as $indice => $sede) include __DIR__ . '/partials/admin-campana-sede.php'; ?>
                </div>
                <template id="campaign-venue-template">
                    <?php $indice = '__index__'; $sede = $sedeVacia; include __DIR__ . '/partials/admin-campana-sede.php'; ?>
                </template>
                <button class="admin-button admin-button-outline" type="button" id="campaign-add-venue">Agregar sede</button>

                <section aria-labelledby="campaign-map-heading" class="campaign-map-section">
                    <h2 id="campaign-map-heading" tabindex="-1">Ubicación de la sede 1</h2>
                    <p id="campaign-map-help">Toca el mapa para marcar la sede seleccionada.</p>
                    <div id="campaign-map" class="map petlocate-map" role="region" aria-labelledby="campaign-map-heading" aria-describedby="campaign-map-help"></div>
                    <p id="map-library-status" role="status" hidden><?= h(tr('No se pudo cargar el mapa. Intenta recargar la página.')) ?></p>
                    <p id="map-view-status" role="status" hidden></p>
                    <button class="admin-button admin-button-outline" type="button" id="campaign-use-center" disabled>Marcar el centro del mapa</button>
                </section>
                <input type="hidden" name="sedes_completas" value="1">
                <button class="admin-button admin-button-primary" type="submit">Guardar campaña</button>
            </form>

            <section class="admin-surface campaign-list" aria-labelledby="campaign-list-heading">
                <h2 id="campaign-list-heading">Campañas registradas</h2>
                <?php if (!$campanas): ?><p>Aún no hay campañas.</p><?php endif; ?>
                <?php foreach ($campanas as $fila): ?>
                    <div>
                        <a href="<?= h($adminUrl . '?id=' . (int) $fila['id']) ?>"><?= h($fila['titulo']) ?></a>
                        <small><?= h($fila['organizador']) ?> · <?= (int) $fila['sedes'] ?> <?= (int) $fila['sedes'] === 1 ? 'sede' : 'sedes' ?> · <?= $fila['publicada'] ? 'Publicada' : 'Oculta' ?></small>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php if (!$migracionPendiente): ?>
    <?php include __DIR__ . '/partials/mapa-scripts.php'; ?>
    <script src="<?= h(url('assets/pages/admin-campanas.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
