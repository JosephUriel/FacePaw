<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/adopciones.php';
require_once __DIR__ . '/app/veterinarias-mapa.php';
if (!logged_user()) {
    header('Location: ' . url('ingresar.php?destino=veterinaria'));
    exit;
}

header('Cache-Control: no-store');
$userId = (int) logged_user()['id'];
$clinic = veterinaria_activa($userId);
if (!$clinic) {
    http_response_code(403);
}

$states = ['disponible' => 'Disponible', 'adoptada' => 'Adoptada', 'oculta' => 'Oculta'];
$species = ['Perro', 'Gato', 'Otro'];
$sexes = ['Sin confirmar', 'Macho', 'Hembra'];
$fields = ['nombre' => '', 'especie' => '', 'sexo' => $sexes[0], 'edad' => '', 'descripcion' => ''];
$error = '';
$message = $_SESSION['adopcion_aviso'] ?? '';
unset($_SESSION['adopcion_aviso']);

if ($clinic && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(403);
    $action = filter_input(INPUT_POST, 'accion');

    try {
        if ($action === 'perfil') {
            guardar_perfil_veterinaria(db(), $userId, $_POST, $_FILES['logo'] ?? []);
            $_SESSION['adopcion_aviso'] = tr('Perfil de la veterinaria guardado.');
        } elseif ($action === 'publicar') {
            foreach (array_keys($fields) as $field) {
                $fields[$field] = trim((string) filter_input(INPUT_POST, $field));
            }
            if (!texto_adopcion_valido($fields['nombre'], 100) || !texto_adopcion_valido($fields['descripcion'], 1200)
                || ($fields['edad'] !== '' && !texto_adopcion_valido($fields['edad'], 50))
                || !in_array($fields['especie'], $species, true) || !in_array($fields['sexo'], $sexes, true)) {
                throw new RuntimeException('Completa el nombre, la especie, el sexo y la descripción dentro de los límites indicados.');
            }

            $photo = store_image($_FILES['foto'] ?? []);
            try {
                $save = db()->prepare('INSERT INTO adopciones (veterinaria_id, nombre, especie, sexo, edad, descripcion, foto)
                                        SELECT v.usuario_id, ?, ?, ?, ?, ?, ? FROM veterinarias v
                                        JOIN usuarios u ON u.id = v.usuario_id AND u.activo = 1
                                        WHERE v.usuario_id = ? AND v.activo = 1');
                $save->execute([...array_values($fields), $photo, $userId]);
                if ($save->rowCount() !== 1) {
                    throw new RuntimeException('La veterinaria ya no tiene acceso para publicar.');
                }
            } catch (Throwable $e) {
                $path = local_upload_path($photo);
                if ($path) {
                    unlink($path);
                }
                throw $e;
            }
            $_SESSION['adopcion_aviso'] = 'La mascota ya aparece en adopciones.';
        } elseif ($action === 'estado') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $state = filter_input(INPUT_POST, 'estado');
            if (!$id || !is_string($state) || !isset($states[$state])) {
                throw new RuntimeException('Selecciona un estado válido.');
            }
            $save = db()->prepare('UPDATE adopciones a
                                   JOIN veterinarias v ON v.usuario_id = a.veterinaria_id AND v.activo = 1
                                   JOIN usuarios u ON u.id = v.usuario_id AND u.activo = 1
                                   SET a.estado = ? WHERE a.id = ? AND a.veterinaria_id = ?');
            $save->execute([$state, $id, $userId]);
            $_SESSION['adopcion_aviso'] = $save->rowCount() === 1
                ? 'Estado actualizado.' : 'No hubo cambios en la publicación.';
        } else {
            throw new RuntimeException('Acción no válida.');
        }
        header('Location: ' . url('panel-adopciones.php'), true, 303);
        exit;
    } catch (PDOException $e) {
        $error = tr('No pudimos guardar los cambios. Inténtalo de nuevo.');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

$records = [];
if ($clinic) {
    $perfil = perfil_veterinaria(db(), $userId);
    $perfilError = $error && ($action ?? '') === 'perfil';
    if ($perfilError) {
        foreach (['distrito','direccion','latitud','longitud','publicada'] as $campo) {
            $perfil[$campo] = (string) filter_input(INPUT_POST, $campo);
        }
    }
    $query = db()->prepare('SELECT id, nombre, especie, estado FROM adopciones WHERE veterinaria_id = ? ORDER BY id DESC');
    $query->execute([$userId]);
    $records = $query->fetchAll();
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Panel de adopciones · FacePaw')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/adopciones.css?v=20261213-panel')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/forms.css?v=20261129-picker')) ?>">
    <script src="<?= h(url('assets/photo-picker.js?v=20261207-idiomas')) ?>" defer></script>
    <?php if ($clinic): ?>
        <?php include __DIR__ . '/partials/mapa-estilos.php'; ?>
        <link rel="stylesheet" href="<?= h(url('assets/pages/veterinarias-mapa.css?v=1')) ?>">
    <?php endif; ?>
</head>
<body class="refined-page">
<?php include __DIR__ . '/partials/nav.php'; ?>
<main class="wrap adoption-panel">
    <div class="page-title adoption-heading">
        <div>
            <h1><?= h(tr('Panel de adopciones')) ?></h1>
            <?php if ($clinic): ?><p class="sub"><?= h($clinic['nombre']) ?></p><?php endif; ?>
        </div>
        <a class="ui-button ui-button-outline" href="<?= h(url('adopciones.php')) ?>"><?= h(tr('Ver adopciones')) ?></a>
    </div>

    <?php if (!$clinic): ?>
        <p class="alert" role="alert"><?= h(tr('Tu cuenta no tiene acceso al panel de veterinarias. Comunícate con soporte de FacePaw para solicitar acceso o verificar el correo asociado a tu veterinaria.')) ?></p>
    <?php else: ?>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if ($message): ?><div class="alert" role="status"><?= h($message) ?></div><?php endif; ?>

        <?php include __DIR__ . '/partials/perfil-veterinaria.php'; ?>
        <div class="adoption-workspace">
        <form class="form-card adoption-form" method="post" enctype="multipart/form-data" aria-labelledby="new-adoption-title">
            <h2 id="new-adoption-title"><?= h(tr('Publicar mascota en adopción')) ?></h2>
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="accion" value="publicar">

            <div class="adoption-form-grid">
                <div class="field adoption-name-field">
                    <label for="nombre"><?= h(tr('Nombre de la mascota')) ?></label>
                    <input id="nombre" name="nombre" value="<?= h($fields['nombre']) ?>" required maxlength="100">
                </div>
                <div class="field adoption-age-field">
                    <label for="edad"><?= h(tr('Edad aproximada (opcional)')) ?></label>
                    <input id="edad" name="edad" value="<?= h($fields['edad']) ?>" maxlength="50" placeholder="Ej. 2 años">
                </div>
                <div class="field">
                    <label for="especie"><?= h(tr('Especie')) ?></label>
                    <select id="especie" name="especie" required>
                        <option value=""><?= h(tr('Selecciona')) ?></option>
                        <?php foreach ($species as $value): ?>
                            <option<?= $fields['especie'] === $value ? ' selected' : '' ?>><?= h($value) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="sexo"><?= h(tr('Sexo')) ?></label>
                    <select id="sexo" name="sexo" required>
                        <?php foreach ($sexes as $value): ?>
                            <option<?= $fields['sexo'] === $value ? ' selected' : '' ?>><?= h($value) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="adoption-details-grid">
                <div class="field">
                    <label for="descripcion"><?= h(tr('Descripción')) ?></label>
                    <textarea id="descripcion" name="descripcion" maxlength="1200" required><?= h($fields['descripcion']) ?></textarea>
                </div>
                <?php
                $photoPicker = ['id' => 'foto', 'name' => 'foto'];
                include __DIR__ . '/partials/photo-picker.php';
                ?>
            </div>
            <div class="adoption-actions">
                <button class="ui-button ui-button-primary" type="submit"><?= h(tr('Publicar adopción')) ?></button>
            </div>
        </form>

        <section class="adoption-publications form-card" aria-labelledby="my-adoptions-title">
            <h2 id="my-adoptions-title"><?= h(tr('Mis publicaciones de adopción')) ?></h2>
            <div class="adoption-records">
                <?php if (!$records): ?>
                    <p class="adoption-empty">Aún no has publicado mascotas en adopción.</p>
                <?php endif; ?>
                <?php foreach ($records as $record): ?>
                    <article class="adoption-record">
                        <div>
                            <h3><?= h($record['nombre']) ?></h3>
                            <p class="adoption-meta"><?= h($record['especie'] . ' · ' . $states[$record['estado']]) ?></p>
                        </div>
                        <form method="post" aria-label="<?= h('Cambiar estado de ' . $record['nombre']) ?>">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="accion" value="estado">
                            <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                            <select name="estado" aria-label="Estado de la adopción">
                                <?php foreach ($states as $key => $label): ?>
                                    <option value="<?= h($key) ?>"<?= $record['estado'] === $key ? ' selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="ui-button ui-button-outline" type="submit"><?= h(tr('Guardar estado')) ?></button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
