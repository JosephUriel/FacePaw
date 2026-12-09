<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/adopciones.php';
require_login();

if (!admin_activo()) {
    http_response_code(403);
    exit('Acceso restringido al administrador de FacePaw.');
}
header('Cache-Control: no-store');

$email = $name = $phone = $error = '';
$enabled = true;
$saved = !empty($_SESSION['veterinaria_guardada']);
unset($_SESSION['veterinaria_guardada']);
$clinicId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$clinic = null;
if ($clinicId) {
    $clinicQuery = db()->prepare('SELECT u.correo, v.nombre, v.whatsapp, v.activo FROM veterinarias v JOIN usuarios u ON u.id = v.usuario_id WHERE v.usuario_id = ?');
    $clinicQuery->execute([$clinicId]);
    $clinic = $clinicQuery->fetch();
    if (!$clinic) {
        http_response_code(404);
        exit('Veterinaria no encontrada.');
    }
    $email = $clinic['correo'];
    $name = $clinic['nombre'];
    $phone = '+' . $clinic['whatsapp'];
    $enabled = (bool) $clinic['activo'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(403);
    $email = $clinic ? $clinic['correo'] : trim((string) filter_input(INPUT_POST, 'correo'));
    $name = trim((string) filter_input(INPUT_POST, 'nombre'));
    $phone = trim((string) filter_input(INPUT_POST, 'whatsapp'));
    $number = ltrim(preg_replace('/[\s().-]+/', '', $phone), '+');
    $enabled = filter_input(INPUT_POST, 'activa') === '1';
    $password = $clinic ? '' : (filter_input(INPUT_POST, 'password') ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !texto_adopcion_valido($name, 120)
        || !preg_match('/^[1-9][0-9]{7,14}$/D', $number)) {
        $error = 'Ingresa un correo válido, el nombre de la veterinaria y su WhatsApp con código de país.';
    } elseif ($password !== '' && (strlen($password) > 72 || str_contains($password, "\0")
        || !preg_match('/^.{8,}$/usD', $password) || !preg_match('/\p{L}/u', $password) || !preg_match('/[0-9]/', $password))) {
        $error = 'Usa una contraseña de 8 caracteres o más, con letras y números, y de hasta 72 bytes.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $account = $pdo->prepare('SELECT id, rol, activo FROM usuarios WHERE correo = ? FOR UPDATE');
            $account->execute([$email]);
            $user = $account->fetch();
            if ($clinic) {
                if (!$user || (int) $user['id'] !== $clinicId || ($enabled && (!$user['activo'] || $user['rol'] !== 'usuario'))) {
                    throw new DomainException('Para habilitar el acceso, la cuenta debe ser de usuario y estar activa.');
                }
                $id = $clinicId;
            } elseif ($user) {
                if ($user['rol'] !== 'usuario' || !$user['activo']) {
                    throw new DomainException('Usa un correo de una cuenta de usuario activa o crea una cuenta nueva.');
                }
                if ($password !== '') {
                    throw new DomainException('Ese correo ya tiene cuenta. Vincúlala dejando la contraseña vacía o usa otro correo.');
                }
                $id = (int) $user['id'];
            } else {
                if ($password === '') {
                    throw new DomainException('Ingresa una contraseña inicial para crear el acceso de esta veterinaria.');
                }
                $id = db_insertar_id($pdo, "INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES (?, ?, ?, 'usuario')",
                    [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            }
            $conflicto = db_postgres($pdo)
                ? 'ON CONFLICT (usuario_id) DO UPDATE SET nombre = EXCLUDED.nombre, whatsapp = EXCLUDED.whatsapp, activo = EXCLUDED.activo'
                : 'ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), whatsapp = VALUES(whatsapp), activo = VALUES(activo)';
            $upsert = $pdo->prepare('INSERT INTO veterinarias (usuario_id, nombre, whatsapp, activo) VALUES (?, ?, ?, ?) ' . $conflicto);
            $upsert->execute([$id, $name, $number, (int) $enabled]);
            $pdo->commit();
            $_SESSION['veterinaria_guardada'] = true;
            header('Location: ' . url('veterinarias.php'), true, 303);
            exit;
        } catch (DomainException $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'No pudimos guardar la veterinaria. Revisa los datos e inténtalo de nuevo.';
        }
    }
}

$clinics = db()->query('SELECT v.usuario_id, v.nombre, v.whatsapp, v.activo, u.activo AS cuenta_activa, u.correo,
                               (SELECT COUNT(*) FROM adopciones a WHERE a.veterinaria_id = v.usuario_id) AS adopciones,
                               (SELECT COUNT(*) FROM reportes r WHERE r.usuario_id = v.usuario_id) AS reportes
                        FROM veterinarias v JOIN usuarios u ON u.id = v.usuario_id ORDER BY v.nombre')->fetchAll();
$adminSection = 'clinicas';
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= h(tr('Administrar veterinarias · FacePaw')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/mobile-ui.css?v=20261118-2')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/adopciones.css?v=1')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/admin.css?v=6')) ?>">
</head>
<body class="refined-page admin-page">
<div class="admin-shell">
<?php include __DIR__ . '/partials/admin-menu.php'; ?>
<main class="admin-main" id="contenido">
    <div class="admin-section-head">
        <div>
            <h1>Clínicas veterinarias</h1>
            <p>Gestiona su acceso y consulta sus reportes y adopciones.</p>
        </div>
    </div>
    <?php if ($saved): ?><p class="admin-notice" role="status">Acceso de la veterinaria actualizado.</p><?php endif; ?>
    <?php if ($error): ?><p class="admin-notice admin-notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <div class="admin-clinic-layout">
    <form class="admin-surface adoption-form" id="acceso" method="post">
        <h2><?= $clinic ? 'Editar veterinaria' : 'Registrar veterinaria' ?></h2>
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div class="field">
            <label for="correo">Correo de la cuenta de FacePaw</label>
            <input type="email" id="correo" name="correo" value="<?= h($email) ?>" maxlength="190" autocomplete="off"<?= $clinic ? ' readonly' : ' required' ?>>
        </div>
        <?php if (!$clinic): ?>
            <div class="field">
                <label for="password">Contraseña inicial de la veterinaria</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="vet-password-help">
                <small id="vet-password-help">Usa al menos 8 caracteres, con letras y números. Déjala vacía si vas a vincular una cuenta existente con su propio acceso.</small>
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="nombre">Nombre público de la veterinaria</label>
            <input id="nombre" name="nombre" value="<?= h($name) ?>" maxlength="120" required>
        </div>
        <div class="field">
            <label for="whatsapp">WhatsApp público con código de país</label>
            <input type="tel" id="whatsapp" name="whatsapp" value="<?= h($phone) ?>" maxlength="25" placeholder="+51 987 654 321" required>
        </div>
        <label><input type="checkbox" name="activa" value="1"<?= $enabled ? ' checked' : '' ?>> Permitir publicar adopciones</label>
        <div class="adoption-actions">
            <button class="admin-button admin-button-primary" type="submit">Guardar veterinaria</button>
            <?php if ($clinic): ?><a class="admin-button admin-button-outline" href="<?= h(url('veterinarias.php')) ?>">Cancelar edición</a><?php endif; ?>
        </div>
    </form>
    <section class="admin-surface admin-clinic-directory" aria-labelledby="clinics-title">
        <h2 id="clinics-title">Veterinarias registradas</h2>
        <div class="adoption-records">
            <?php if (!$clinics): ?><p class="adoption-empty">Todavía no hay veterinarias registradas.</p><?php endif; ?>
            <?php foreach ($clinics as $record): ?>
                <article class="admin-clinic-record">
                    <div>
                        <h3><?= h($record['nombre']) ?></h3>
                        <p class="adoption-meta"><?= h($record['correo'] . ' · +' . $record['whatsapp']) ?></p>
                    </div>
                    <div>
                        <p class="admin-state"><?= $record['activo'] && $record['cuenta_activa'] ? 'Acceso activo' : 'Acceso desactivado' ?></p>
                        <div class="adoption-actions">
                            <a href="<?= h(url('veterinarias.php?id=' . (int) $record['usuario_id'] . '#acceso')) ?>">Editar acceso</a>
                            <a href="<?= h(url('admin.php?seccion=adopciones&veterinaria=' . (int) $record['usuario_id'])) ?>">Adopciones (<?= (int) $record['adopciones'] ?>)</a>
                            <a href="<?= h(url('admin.php?seccion=mascotas&veterinaria=' . (int) $record['usuario_id'])) ?>"><?= h(sprintf(tr('Reportes (%d)'), (int) $record['reportes'])) ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    </div>
</main>
</div>
</body>
</html>
