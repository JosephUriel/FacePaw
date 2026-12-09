<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/google-auth.php';
require_once __DIR__ . '/app/adopciones.php';

$sessionUser = logged_user();
if (!$sessionUser) {
    header('Location: ' . url('ingresar.php?destino=cuenta'));
    exit;
}

header('Cache-Control: no-store');

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$isPasswordPost = $isPost && ($_POST['accion'] ?? '') === 'password';
if ($isPost) {
    csrf_check(403);
}

$error = '';
$saved = $_SESSION['cuenta_guardada'] ?? null;
unset($_SESSION['cuenta_guardada']);
$profile = null;
$googleSettings = google_oauth_settings();
$googleReady = $googleSettings !== null && google_oauth_web_origin_matches($googleSettings['redirect_uri']);
$googleAccountError = $_SESSION['google_account_error'] ?? '';
$googleAccountSaved = !empty($_SESSION['google_account_saved']);
unset($_SESSION['google_account_error'], $_SESSION['google_account_saved']);
$pdo = null;

try {
    $pdo = db();
    if ($isPost) {
        $pdo->beginTransaction();
    }

    // Algunas bases anteriores no incluyen el teléfono del perfil.
    $query = $pdo->prepare('SELECT * FROM usuarios WHERE id = ? AND activo = 1' . ($isPost ? ' FOR UPDATE' : ''));
    $query->execute([$sessionUser['id']]);
    $profile = $query->fetch();

    if (!$profile) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        unset($_SESSION['usuario']);
        header('Location: ' . url('ingresar.php?destino=cuenta'));
        exit;
    }

    $hasPhone = array_key_exists('telefono', $profile);
    $nombre = $profile['nombre'];
    $correo = $profile['correo'];
    $telefono = $profile['telefono'] ?? '';
    $_SESSION['usuario']['nombre'] = $nombre;
    $_SESSION['usuario']['correo'] = $correo;

    if ($isPasswordPost) {
        $currentPassword = (string) filter_input(INPUT_POST, 'password_cambio_actual');
        $newPassword = (string) filter_input(INPUT_POST, 'password_nueva');
        $confirmation = (string) filter_input(INPUT_POST, 'password_confirmacion');

        if (!$profile['password_hash'] || !password_verify($currentPassword, $profile['password_hash'])) {
            $error = 'La contraseña actual es incorrecta.';
        } elseif (strlen($newPassword) > 72 || str_contains($newPassword, "\0")) {
            $error = 'Ingresa una contraseña nueva más corta y usa caracteres válidos.';
        } elseif (!preg_match('/^.{8,}$/usD', $newPassword) || !preg_match('/\p{L}/u', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            $error = 'Usa al menos 8 caracteres, con letras y números.';
        } elseif ($newPassword !== $confirmation) {
            $error = 'La nueva contraseña y su confirmación no coinciden.';
        } elseif (password_verify($newPassword, $profile['password_hash'])) {
            $error = 'La nueva contraseña debe ser distinta a la actual.';
        }

        if ($error !== '') {
            $pdo->rollBack();
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $invalidateToken = array_key_exists('api_token', $profile) ? ', api_token = NULL' : '';
            $update = $pdo->prepare('UPDATE usuarios SET password_hash = ?' . $invalidateToken . ' WHERE id = ?');
            $update->execute([$hash, $sessionUser['id']]);
            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['cuenta_guardada'] = 'password';
            header('Location: ' . url('mi-cuenta.php#cambiar-contrasena'), true, 303);
            exit;
        }
    } elseif ($isPost) {
        $nombre = trim((string) filter_input(INPUT_POST, 'nombre'));
        $correo = trim((string) filter_input(INPUT_POST, 'correo'));
        $telefono = $hasPhone ? trim((string) filter_input(INPUT_POST, 'telefono')) : '';
        $correoChanged = $correo !== $profile['correo'];
        $currentPassword = (string) filter_input(INPUT_POST, 'password_actual');
        $phoneDigits = preg_replace('/[^0-9]/', '', $telefono);
        $phoneInvalid = $telefono !== '' && (
            strlen($telefono) > 25 || strlen($phoneDigits) < 9 || strlen($phoneDigits) > 15
            || !preg_match('/^\+?[0-9(). -]+$/D', $telefono)
        );

        if (!preg_match('/^.{1,120}$/usD', $nombre)) {
            $error = 'Ingresa un nombre de hasta 120 caracteres.';
        } elseif (strlen($correo) > 190 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo electrónico válido.';
        } elseif ($telefono !== ($profile['telefono'] ?? '') && $phoneInvalid) {
            $error = 'Ingresa un teléfono válido de 9 a 15 dígitos.';
        } elseif ($correoChanged && !$profile['password_hash']) {
            $error = 'El correo está asociado a tu acceso con Google.';
        } elseif ($correoChanged && !password_verify($currentPassword, $profile['password_hash'])) {
            $error = 'Confirma tu contraseña actual para cambiar el correo.';
        }

        if ($error !== '') {
            $pdo->rollBack();
        } else {
            $fields = ['nombre = ?', 'correo = ?'];
            $values = [$nombre, $correo];
            if ($hasPhone) {
                $fields[] = 'telefono = ?';
                $values[] = $telefono === '' ? null : $telefono;
            }
            $values[] = $sessionUser['id'];
            $update = $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $fields) . ' WHERE id = ?');
            $update->execute($values);
            $pdo->commit();

            $_SESSION['usuario']['nombre'] = $nombre;
            $_SESSION['usuario']['correo'] = $correo;
            $_SESSION['cuenta_guardada'] = 'perfil';
            header('Location: ' . url('mi-cuenta.php'), true, 303);
            exit;
        }
    }
} catch (PDOException $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = (int) ($e->errorInfo[1] ?? 0) === 1062
        ? 'Ese correo ya está registrado. Usa uno diferente.'
        : ($isPost ? 'No pudimos guardar tus cambios. Inténtalo de nuevo.' : 'No pudimos cargar tu cuenta. Inténtalo de nuevo.');
}

$adoptionPanel = false;
if ($profile) {
    try {
        $adoptionPanel = veterinaria_activa((int) $profile['id']) !== null;
    } catch (PDOException $e) {
        $adoptionPanel = false;
    }
}
?>
<!doctype html>
<html lang="<?= h(idioma()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(tr('Mi cuenta · FacePaw')) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/app.css?v=20261106-black')) ?>">
    <link rel="stylesheet" href="<?= h(url('assets/pages/cuenta.css?v=20261127-layout')) ?>">
</head>
<body class="refined-page">

<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="wrap account-page">
    <div class="page-title">
        <h1><?= h(tr('Mi cuenta')) ?></h1>
        <p class="sub">Actualiza tus datos personales y de inicio de sesión.</p>
    </div>

    <nav class="account-shortcuts" aria-label="Accesos de Mi cuenta">
        <a class="account-shortcut" href="<?= h(url('alertas.php')) ?>"><span><?= h(tr('Alertas por ubicación')) ?></span><span class="account-shortcut-arrow" aria-hidden="true">↗</span></a>
        <?php if (($profile['rol'] ?? '') === 'admin'): ?>
            <a class="account-shortcut account-shortcut-primary" href="<?= h(url('admin.php')) ?>"><span>Panel administrador</span><span class="account-shortcut-arrow" aria-hidden="true">↗</span></a>
            <a class="account-shortcut" href="<?= h(url('veterinarias.php')) ?>"><span>Administrar veterinarias</span><span class="account-shortcut-arrow" aria-hidden="true">↗</span></a>
        <?php endif; ?>
        <?php if ($adoptionPanel): ?>
            <a class="account-shortcut" href="<?= h(url('panel-adopciones.php')) ?>"><span><?= h(tr('Panel de adopciones')) ?></span><span class="account-shortcut-arrow" aria-hidden="true">↗</span></a>
        <?php endif; ?>
        <?php if (!empty($profile['password_hash'])): ?>
            <a class="account-shortcut" href="#cambiar-contrasena"><span><?= h(tr('Cambiar contraseña')) ?></span><span class="account-shortcut-arrow" aria-hidden="true">↓</span></a>
        <?php endif; ?>
    </nav>

    <?php if ($error !== '' && (!$isPasswordPost || !$profile)): ?>
        <div class="alert error" role="alert"><?= h($error) ?></div>
    <?php elseif ($saved === 'perfil'): ?>
        <div class="alert" role="status">Guardamos los cambios de tu cuenta.</div>
    <?php endif; ?>

    <?php if ($profile): ?>
      <div class="account-forms">
        <form class="form-card account-form account-profile" method="post" aria-labelledby="account-profile-title">
            <h2 id="account-profile-title">Datos personales</h2>
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <div class="field">
                <label for="nombre"><?= h(tr('Nombre completo')) ?></label>
                <input id="nombre" name="nombre" value="<?= h($nombre) ?>" autocomplete="name" maxlength="120" required>
            </div>

            <?php if ($hasPhone): ?>
                <div class="field">
                    <label for="telefono">Teléfono (opcional)</label>
                    <input type="tel" id="telefono" name="telefono" value="<?= h($telefono) ?>" autocomplete="tel" maxlength="25">
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="correo"><?= h(tr('Correo electrónico')) ?></label>
                <input type="email" id="correo" name="correo" value="<?= h($correo) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="190"<?= $profile['password_hash'] ? ' required' : ' readonly' ?>>
            </div>

            <?php if ($profile['password_hash']): ?>
                <div class="field">
                    <label for="password_actual"><?= h(tr('Contraseña actual')) ?></label>
                    <input type="password" id="password_actual" name="password_actual" autocomplete="current-password" aria-describedby="account-password-help">
                    <small id="account-password-help">Complétala solo si cambias el correo electrónico.</small>
                </div>
            <?php endif; ?>

            <div class="account-actions">
                <button type="submit" class="ui-button ui-button-primary"><?= h(tr('Guardar cambios')) ?></button>
                <a class="ui-button ui-button-outline" href="<?= h(url('mis-reportes.php')) ?>"><?= h(tr('Mis reportes')) ?></a>
            </div>
        </form>

        <?php if ($profile['password_hash']): ?>
            <form id="cambiar-contrasena" class="form-card account-form" tabindex="-1" method="post" action="<?= h(url('mi-cuenta.php#cambiar-contrasena')) ?>" aria-labelledby="account-security-title">
                <h2 id="account-security-title"><?= h(tr('Cambiar contraseña')) ?></h2>
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="accion" value="password">

                <?php if ($isPasswordPost && $error !== ''): ?>
                    <div class="alert error" role="alert"><?= h($error) ?></div>
                <?php elseif ($saved === 'password'): ?>
                    <div class="alert" role="status">Actualizamos tu contraseña.</div>
                <?php endif; ?>

                <div class="field">
                    <label for="password_cambio_actual"><?= h(tr('Contraseña actual')) ?></label>
                    <input type="password" id="password_cambio_actual" name="password_cambio_actual" autocomplete="current-password" required>
                </div>

                <div class="field">
                    <label for="password_nueva"><?= h(tr('Nueva contraseña')) ?></label>
                    <input type="password" id="password_nueva" name="password_nueva" autocomplete="new-password" aria-describedby="new-password-help" minlength="8" required>
                    <small id="new-password-help">Usa al menos 8 caracteres, con letras y números.</small>
                </div>

                <div class="field">
                    <label for="password_confirmacion">Confirma la nueva contraseña</label>
                    <input type="password" id="password_confirmacion" name="password_confirmacion" autocomplete="new-password" minlength="8" required>
                </div>

                <div class="account-actions">
                    <button type="submit" class="ui-button ui-button-primary"><?= h(tr('Actualizar contraseña')) ?></button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($googleSettings !== null || $googleAccountError || !empty($profile['google_subject'])): ?>
            <section id="cuenta-google" class="form-card account-form" aria-labelledby="account-google-title">
                <h2 id="account-google-title">Acceso con Google</h2>

                <?php if ($googleAccountError): ?>
                    <div class="alert error" role="alert"><?= h($googleAccountError) ?></div>
                <?php elseif ($googleAccountSaved): ?>
                    <div class="alert" role="status">Vinculamos tu cuenta a Google.</div>
                <?php endif; ?>

                <?php if ($googleSettings !== null && !$googleReady): ?>
                    <p>El acceso con Google no está disponible en esta dirección.</p>
                <?php elseif (!empty($profile['google_subject'])): ?>
                    <p>Ya puedes usar Google para iniciar sesión en esta cuenta.</p>
                <?php elseif ($googleReady): ?>
                    <form class="account-google-form" method="post" action="<?= h(url('google-callback.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="accion" value="vincular">

                        <div class="field">
                            <label for="password_google">Contraseña actual de FacePaw</label>
                            <input type="password" id="password_google" name="password_google" autocomplete="current-password" aria-describedby="google-link-help" required>
                            <small id="google-link-help">Al continuar, elige en Google el mismo correo que usas en FacePaw.</small>
                        </div>

                        <div class="account-actions">
                            <button type="submit" class="ui-button ui-button-outline">Vincular Google</button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
      </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
